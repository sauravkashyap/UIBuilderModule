import { useState, useEffect, useRef } from 'react';
import {
  DndContext,
  closestCenter,
  KeyboardSensor,
  PointerSensor,
  useSensor,
  useSensors,
  DragOverlay,
  defaultDropAnimationSideEffects,
  MeasuringStrategy,
  pointerWithin,
  rectIntersection,
} from '@dnd-kit/core';
import './App.css';
import { Agentation } from 'agentation';
import { Eye, Settings, CircleHelp, Plus, X } from 'lucide-react';

// Constants & Utils
import { ELEMENT_CATEGORIES, CONTAINER_TAGS } from './constants/elements';
import { getCustomClassesOnly } from './utils/styleUtils';
import { 
  deepClone, 
  findNodeById, 
  findNodeLocation, 
  hydrateTree, 
  deleteNodeById, 
  canAcceptChild,
  findComponentRootForNode,
  applyComponentValues,
  cleanLegacySchema
} from './utils/treeUtils';

// Components
import { NodeCard } from './components/NodeCard';
import { SortableNode } from './components/SortableNode';
import { CanvasRoot } from './components/CanvasRoot';
import { Sidebar } from './components/Sidebar';
import { PropertiesPanel } from './components/PropertiesPanel';
import { ActionBar } from './components/ActionBar';
import { StyleBuilder } from './components/StyleBuilder';
import { DragStateContext } from './contexts/DragStateContext';
import PreviewModal from './components/PreviewModal';

function App({ mode, initialLayout, initialSchema, availableComponents: initialComponents, onUpdate, onSavePage: externalSavePage, initialStyle, onSaveStyle, onBackStyle }) {
  const [layoutTree, setLayoutTree] = useState(() => {
    // ... (rest of initial state logic)
    const rawTree = initialLayout || [];
    const hydrateComponents = (nodes) => {
      return (nodes || []).map(node => {
        if (!node) return null;
        let hydratedNode = { ...node };
        if (node.component_id && (!node.children || node.children.length === 0)) {
          const comp = (initialComponents || []).find(c => c.id === node.component_id);
          if (comp) {
            try {
              const masterLayout = typeof comp.layout_tree === 'string' ? JSON.parse(comp.layout_tree) : comp.layout_tree;

              // Detect a single-leaf component: master layout is exactly one non-container,
              // childless element. In this case the instance node itself IS that element —
              // inflating master layout as children would create a duplicate wrapper.
              const masterRoot = masterLayout && masterLayout[0];
              const isSingleLeaf =
                masterLayout &&
                masterLayout.length === 1 &&
                masterRoot &&
                !CONTAINER_TAGS.includes(masterRoot.tag || masterRoot.type || '') &&
                !(masterRoot.children && masterRoot.children.length > 0);

              hydratedNode.isComponentRoot = true;

              if (!hydratedNode.values) {
                hydratedNode.values = {};
                const schema = typeof comp.form_schema === 'string' ? JSON.parse(comp.form_schema) : comp.form_schema;
                if (schema && typeof schema === 'object') {
                  Object.entries(schema).forEach(([fieldKey, fieldDef]) => {
                    if (fieldDef && fieldDef.default) {
                      hydratedNode.values[fieldKey] = { ...fieldDef.default };
                    }
                  });
                }
              }

              if (isSingleLeaf) {
                // The instance node already IS the leaf element.
                // Re-apply any override values directly to the node's own content/props.
                applyComponentValues([hydratedNode], hydratedNode.values);
              } else {
                const cloneWithNewIds = (n) => {
                  if (!n) return null;
                  const nn = {
                    ...n,
                    tag: n.tag || n.type,
                    id: Math.random().toString(36).substr(2, 9),
                    originalId: n.originalId || n.id,
                    originalContent: n.originalContent !== undefined ? n.originalContent : n.content,
                    originalProps: n.originalProps || (n.props ? { ...n.props } : {})
                  };
                  if (nn.children) nn.children = nn.children.map(cloneWithNewIds);
                  return nn;
                };
                hydratedNode.children = (masterLayout || []).map(cloneWithNewIds).filter(Boolean);
                applyComponentValues(hydratedNode.children, hydratedNode.values);
              }
            } catch (e) { console.error('Failed to hydrate component on load', e); }
          }
        }
        if (hydratedNode.children) hydratedNode.children = hydrateComponents(hydratedNode.children);
        return hydratedNode;
      }).filter(Boolean);
    };
    return hydrateTree(hydrateComponents(rawTree));
  });

  const [availableComponents, setAvailableComponents] = useState(() => {
    const rawComps = initialComponents || [];
    return rawComps.map(comp => ({
      ...comp,
      layout_tree: comp.layout_tree ? (typeof comp.layout_tree === 'string' ? JSON.parse(comp.layout_tree) : hydrateTree(comp.layout_tree)) : [],
      form_schema: cleanLegacySchema(comp.form_schema)
    }));
  });
  const [customStyles, setCustomStyles] = useState([]);
  const [selectedNodeId, setSelectedNodeId] = useState(null);
  const [currentStyle, setCurrentStyle] = useState(null);
  const [propertiesOpenId, setPropertiesOpenId] = useState(null);
  const [sidebarOpen, setSidebarOpen] = useState(false);
  const [activeNode, setActiveNode] = useState(null);
  const [isDraggingGlobal, setIsDraggingGlobal] = useState(false);
  const [isAllCollapsed, setIsAllCollapsed] = useState(false);
  const [pendingParentId, setPendingParentId] = useState(null);
  const [isPreviewOpen, setIsPreviewOpen] = useState(false);

  // Add class to body when UI Builder is active
  useEffect(() => {
    document.body.classList.add('using-ui-builder');
    return () => {
      document.body.classList.remove('using-ui-builder');
    };
  }, []);


  // Helper to get Drupal CSRF headers for authenticated requests
  const getCsrfHeaders = () => ({
    'Content-Type': 'application/json',
    'X-CSRF-Token': window.drupalSettings?.ui_page_builder?.csrf_token || '',
  });

  // Fetch custom styles from Drupal
  useEffect(() => {
    const onNodeUpdate = (e) => {
      const { id, updates } = e.detail;
      setLayoutTree(prev => {
        const tree = deepClone(prev);
        const node = findNodeById(tree, id);
        if (node) Object.assign(node, updates);
        return tree;
      });
    };
    window.addEventListener('ss-update-node-field', onNodeUpdate);
    return () => window.removeEventListener('ss-update-node-field', onNodeUpdate);
  }, []);

  // Fetch custom styles from Drupal
  useEffect(() => {
    fetch('/api/ui-builder/styles', { credentials: 'same-origin' })
      .then(res => res.json())
      .then(data => {
        setCustomStyles(data);
      })
      .catch(err => console.error('Failed to fetch styles:', err));
  }, []);

  const selectStyle = (id) => {
    const style = customStyles.find(s => s.id === id) || { id, label: id, data: null };
    setCurrentStyle(style);
    setSidebarOpen(false);
  };
  
  // Ref so sidebar click handlers always see the latest selectedNodeId (no stale closure)
  const selectedNodeIdRef = useRef(null);
  
  // Single click — select/highlight only (for drag-drop)
  const selectNode = (id) => {
    const compRoot = findComponentRootForNode(layoutTree, id);
    const targetId = compRoot ? compRoot.id : id;
    setSelectedNodeId(targetId);
    setCurrentStyle(null);
    selectedNodeIdRef.current = targetId;
  };

  const startTargetedAdd = (parentId) => {
    setPendingParentId(parentId);
    setSidebarOpen(true);
    setSelectedNodeId(parentId);
    selectedNodeIdRef.current = parentId;
  };

  // Double click — open properties panel
  const openProperties = (id) => {
    const compRoot = findComponentRootForNode(layoutTree, id);
    const targetId = compRoot ? compRoot.id : id;
    setSelectedNodeId(targetId);
    setCurrentStyle(null);
    setPropertiesOpenId(targetId);
    selectedNodeIdRef.current = targetId;
  };

  const sensors = useSensors(
    useSensor(PointerSensor, { activationConstraint: { distance: 5 } }),
    useSensor(KeyboardSensor)
  );

  // Sync to Drupal (Auto-sync for standard mode)
  useEffect(() => {
    if (mode === 'architect') {
      const newSchema = {};
      const transformedTree = deepClone(layoutTree);
      const processNodes = nodes => {
        nodes.forEach(node => {
          const isContainer = CONTAINER_TAGS.includes(node.tag);
          const shouldBeField = node.isField !== undefined ? node.isField : !isContainer;

          if (shouldBeField) {
            let key = node.fieldLabel
              ? node.fieldLabel.toLowerCase().replace(/\s+/g, '_').replace(/[^\w]/g, '')
              : '';
            
            if (!key && node.fieldMode === 'mapping' && typeof node.content === 'string') {
              key = node.content.toLowerCase().replace(/\s+/g, '_').replace(/[:.]/g, '_').replace(/[^\w]/g, '');
            }
            
            if (!key) {
              key = `field_${node.id}`;
            }
            
            let previewContent = typeof node.content === 'string' ? node.content.trim() : (node.tag === 'img' ? 'Image' : '');
            if (/^\{\{\s*field_/i.test(previewContent)) previewContent = '';
            const defaultTitle = previewContent ? `${node.tag.toUpperCase()}: ${previewContent.substring(0, 20)}` : `${node.tag.toUpperCase()} Field`;
            const title = node.fieldLabel || (node.fieldMode === 'mapping' ? `Mapped: ${node.content}` : defaultTitle);
            const fieldType = (node.tag === 'img' || node.tag === 'svg') ? 'image' : 'textfield';
            
            newSchema[key] = { 
              type: fieldType, 
              title, 
              originalTag: node.tag,
              default: { mode: node.fieldMode || 'static', value: node.content || '' } 
            };
            node.content = `{{ ${key} }}`;
          } else {
            if (typeof node.content === 'string' && node.content.includes('{{')) {
              node.content = '';
            }
          }
          if (node.children) processNodes(node.children);
        });
      };
      processNodes(transformedTree);
      if (onUpdate) onUpdate(transformedTree, newSchema);
    } else {
      if (onUpdate) onUpdate(layoutTree);
    }
  }, [layoutTree, mode, onUpdate]);
  
  // ── Dynamic CSS Generation ────────────────────────────────────────────────
  useEffect(() => {
    const styleId = 'uib-dynamic-layout-styles';
    let styleTag = document.getElementById(styleId);
    if (!styleTag) {
      styleTag = document.createElement('style');
      styleTag.id = styleId;
      document.head.appendChild(styleTag);
    }

    const layoutProps = [
      'flexDirection', 
      'justifyContent', 
      'alignItems', 
      'alignSelf', 
      'flexGrow', 
      'flexShrink'
    ];

    const generateStyleTreeRules = (styleData, baseSelector, isCol = false) => {
      if (!styleData) return '';
      let css = '';
      
      const processNode = (node, parentSelector, isRoot = false) => {
        let currentSelector = node.selector ? node.selector.trim() : '';
        if (currentSelector.includes('&')) {
          currentSelector = currentSelector.replace(/&/g, parentSelector);
        } else if (currentSelector.startsWith(':')) {
          currentSelector = `${parentSelector}${currentSelector}`;
        } else {
          currentSelector = `${parentSelector} ${currentSelector}`;
        }

        const rules = [];
        const mediaRules = {};

        if (node.properties) {
          Object.entries(node.properties).forEach(([prop, val]) => {
            if (isRoot && isCol && (prop === 'max-width' || prop === 'flex')) return;
            if (val) rules.push(`${prop}: ${val} !important;`);
          });
        }
        if (node.custom_properties) {
          Object.entries(node.custom_properties).forEach(([prop, val]) => {
            if (!val) return;
            
            if (prop.startsWith('tablet:')) {
              const realProp = prop.replace('tablet:', '');
              if (!mediaRules['tablet']) mediaRules['tablet'] = [];
              mediaRules['tablet'].push(`${realProp}: ${val} !important;`);
            } else if (prop.startsWith('mobile:')) {
              const realProp = prop.replace('mobile:', '');
              if (!mediaRules['mobile']) mediaRules['mobile'] = [];
              mediaRules['mobile'].push(`${realProp}: ${val} !important;`);
            } else {
              if (isRoot && isCol && (prop === 'max-width' || prop === 'flex')) return;
              rules.push(`${prop}: ${val} !important;`);
            }
          });
        }

        if (rules.length > 0) {
          css += `${currentSelector} { ${rules.join(' ')} }\n`;
        }

        if (mediaRules['tablet'] && mediaRules['tablet'].length > 0) {
          css += `@media (max-width: 1024px) { ${currentSelector} { ${mediaRules['tablet'].join(' ')} } }\n`;
        }
        if (mediaRules['mobile'] && mediaRules['mobile'].length > 0) {
          css += `@media (max-width: 767px) { ${currentSelector} { ${mediaRules['mobile'].join(' ')} } }\n`;
        }

        if (node.children) {
          node.children.forEach(child => processNode(child, currentSelector, false));
        }
      };

      processNode(styleData, baseSelector, true);
      return css;
    };

    const generateRules = (nodes) => {
      let css = '';
      nodes.forEach(node => {
        // Determine the best selector to use
        let currentSelector = `.uib-${node.id}`;
        if (node.props && node.props.class) {
          const customClassesStr = getCustomClassesOnly(node.props.class, node.tag, node.label);
          const customClasses = customClassesStr.split(' ').filter(Boolean);
          const manualClasses = customClasses.filter(c => 
            c !== `uib-${node.id}` && 
            !c.startsWith('uib-col-')
          );
          if (manualClasses.length > 0) {
            currentSelector = manualClasses.map(c => `.${c}`).join('');
          }
        }

        // Standard layout props
        if (node.props) {
          const rules = [];
          if (node.props.flexDirection) rules.push(`flex-direction: ${node.props.flexDirection} !important;`);
          if (node.props.justifyContent) rules.push(`justify-content: ${node.props.justifyContent} !important;`);
          if (node.props.alignItems) rules.push(`align-items: ${node.props.alignItems} !important;`);
          if (node.props.alignSelf) rules.push(`align-self: ${node.props.alignSelf} !important;`);
          if (node.props.flexGrow !== undefined && node.props.flexGrow !== 0) rules.push(`flex-grow: ${node.props.flexGrow} !important;`);
          if (node.props.flexShrink !== undefined && node.props.flexShrink !== 1) rules.push(`flex-shrink: ${node.props.flexShrink} !important;`);
          if (node.props.width) rules.push(`width: ${node.props.width} !important;`);
          if (node.props.height) rules.push(`height: ${node.props.height} !important;`);
          
          if (rules.length > 0) {
            css += `${currentSelector} { ${rules.join(' ')} }\n`;
          }
        }

        // Instance styles (Site Studio style)
        if (node.instanceStyles) {
          const isCol = node.props?.class?.split(' ').some(c => c.startsWith('uib-col-'));
          css += generateStyleTreeRules(node.instanceStyles, currentSelector, isCol);
        }

        if (node.children) css += generateRules(node.children);
      });
      return css;
    };

    styleTag.textContent = generateRules(layoutTree);
  }, [layoutTree]);

  // ── Tree Mutations ──────────────────────────────────────────────────────────

  const moveIntoContainer = (draggedId, containerId) => {
    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const locDragged = findNodeLocation(tree, draggedId);
      if (!locDragged) return prev;
      const [dragged] = locDragged.parent.splice(locDragged.index, 1);
      
      const target = findNodeById(tree, containerId);
      if (target) {
        target.children = target.children || [];
        target.children.push(dragged);
      }
      return tree;
    });
  };

  const handleDragStart = (event) => {
    const { active } = event;
    const isSidebarItem = active.data.current?.type === 'sidebar-element';
    console.log('[DnD] dragStart:', active.id, 'sidebar:', isSidebarItem);
    setIsDraggingGlobal(true);

    if (isSidebarItem) {
      const el = active.data.current.element;
      setActiveNode({
        id: active.id,
        tag: el.type,
        label: el.label,
        props: { ...(el.defaultProps || {}) },
        children: []
      });
    } else {
      const node = findNodeById(layoutTree, active.id);
      setActiveNode(node);
    }
  };

  const handleDragOver = (event) => {
    // intentionally left minimal — all logic in handleDragEnd
  };

  const createNewNode = (el) => {
    const cloneWithNewIds = (nodes) => {
      return (nodes || []).map(n => {
        if (!n) return null;
        return {
          ...n,
          tag: n.tag || n.type,
          id: Math.random().toString(36).substr(2, 9),
          children: cloneWithNewIds(n.children)
        };
      }).filter(Boolean);
    };

    return {
      id: Math.random().toString(36).substr(2, 9),
      tag: el.type,
      label: el.label,
      props: { ...(el.defaultProps || { class: '' }) },
      children: el.defaultChildren ? cloneWithNewIds(el.defaultChildren) : [],
      content: el.defaultContent || '',
      fieldMode: 'static',
      isField: el.isField || false,
    };
  };

  const handleRootDragEnd = (event) => {
    const { active, over } = event;
    console.log('[DnD] dragEnd:', active.id, '→', over?.id || 'NONE');
    setActiveNode(null);
    setIsDraggingGlobal(false);
    if (!over) return;

    const isSidebarItem = active.data.current?.type === 'sidebar-element';
    const overId = String(over.id);
    
    setLayoutTree(prev => {
      const tree = deepClone(prev);
      let dragged;

      if (isSidebarItem) {
        const el = active.data.current.element;
        dragged = createNewNode(el);
      } else {
        if (active.id === over.id) return prev;
        const locDragged = findNodeLocation(tree, active.id);
        if (!locDragged) return prev;
        [dragged] = locDragged.parent.splice(locDragged.index, 1);
      }

      // Drop onto canvas root
      if (overId === 'canvas-root') {
        tree.push(dragged);
        return tree;
      }

      // Drop into a gap between children: gap::parentId::index
      if (overId.startsWith('gap::')) {
        const parts = overId.split('::');
        const parentId = parts[1];
        const insertIndex = parseInt(parts[2], 10);

        if (parentId === 'canvas-root') {
          // Insert at specific position in root array
          tree.splice(insertIndex, 0, dragged);
        } else {
          const parentNode = findNodeById(tree, parentId);
          if (parentNode) {
            parentNode.children = parentNode.children || [];
            parentNode.children.splice(insertIndex, 0, dragged);
          } else {
            tree.push(dragged);
          }
        }
        return tree;
      }

      // Drop inside a container: inside::nodeId
      if (overId.startsWith('inside::')) {
        const targetId = overId.replace('inside::', '');
        const targetNode = findNodeById(tree, targetId);
        if (targetNode) {
          targetNode.children = targetNode.children || [];
          targetNode.children.push(dragged);
        } else {
          tree.push(dragged);
        }
        return tree;
      }

      // Fallback: drop directly on a node (legacy behavior)
      const locOver = findNodeLocation(tree, overId);
      if (locOver) {
        const overNode = locOver.parent[locOver.index];
        const isContainerNode = CONTAINER_TAGS.includes(overNode.tag);
        
        if (isContainerNode) {
          overNode.children = overNode.children || [];
          overNode.children.push(dragged);
        } else {
          locOver.parent.splice(locOver.index, 0, dragged);
        }
      } else {
        tree.push(dragged);
      }
      
      return tree;
    });
  };

  const addElement = (el) => {
    const newNode = createNewNode(el);
    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const targetId = pendingParentId || selectedNodeIdRef.current;
      
      if (targetId) {
        const target = findNodeById(tree, targetId);
        if (target && canAcceptChild(target, el)) {
          target.children = target.children || [];
          target.children.push(newNode);
          setPendingParentId(null);
          return tree;
        } else if (target) {
          alert(`Cannot add ${el.label} inside ${target.label || target.tag}`);
          return prev;
        }
      }
      setPendingParentId(null);
      return [...tree, newNode];
    });
  };

  const addComponentInstance = (compId) => {
    const comp = availableComponents.find(c => c.id === compId);
    if (!comp) return;

    let masterLayout = [];
    try {
      masterLayout = typeof comp.layout_tree === 'string' ? JSON.parse(comp.layout_tree) : comp.layout_tree;
    } catch (e) {
      console.error('Failed to parse component layout', e);
    }

    const cloneWithNewIds = (nodes) => {
      return (nodes || []).map(n => {
        if (!n) return null;
        return {
          ...n,
          tag: n.tag || n.type,
          id: Math.random().toString(36).substr(2, 9),
          originalId: n.originalId || n.id,
          originalContent: n.originalContent !== undefined ? n.originalContent : n.content,
          originalProps: n.originalProps || (n.props ? { ...n.props } : {}),
          children: cloneWithNewIds(n.children)
        };
      }).filter(Boolean);
    };

    const initialValues = {};
    const schema = typeof comp.form_schema === 'string' ? JSON.parse(comp.form_schema) : comp.form_schema;
    if (schema && typeof schema === 'object') {
      Object.entries(schema).forEach(([fieldKey, fieldDef]) => {
        if (fieldDef && fieldDef.default) {
          initialValues[fieldKey] = { ...fieldDef.default };
        }
      });
    }

    const clonedChildren = cloneWithNewIds(masterLayout);

    // Detect single-leaf component (matches the hydration path detection).
    const masterRoot = masterLayout && masterLayout[0];
    const isSingleLeaf =
      masterLayout &&
      masterLayout.length === 1 &&
      masterRoot &&
      !CONTAINER_TAGS.includes(masterRoot.tag || masterRoot.type || '') &&
      !(masterRoot.children && masterRoot.children.length > 0);

    if (isSingleLeaf) {
      // For a single-leaf component the cloned element itself is the instance root.
      // Stamp component_id on it and apply values directly to the node.
      const singleNode = {
        ...clonedChildren[0],
        component_id: compId,
        isComponentRoot: true,
        values: initialValues
      };
      applyComponentValues([singleNode], initialValues);
      const nodesToAdd = [singleNode];
      if (nodesToAdd.length === 0) return;

      setLayoutTree(prev => {
        const tree = deepClone(prev);
        const targetId = pendingParentId || selectedNodeIdRef.current;
        if (targetId) {
          const target = findNodeById(tree, targetId);
          const targetIsContainer = CONTAINER_TAGS.includes(target?.tag) || (target?.children && target?.children.length > 0);
          if (targetIsContainer) {
            target.children = target.children || [];
            target.children.push(...nodesToAdd);
            setPendingParentId(null);
            return tree;
          }
        }
        setPendingParentId(null);
        return [...tree, ...nodesToAdd];
      });
      return;
    }

    // Multi-element / container component: apply values to children.
    applyComponentValues(clonedChildren, initialValues);

    const nodesToAdd = clonedChildren.map(n => ({
      ...n,
      component_id: compId,
      isComponentRoot: true,
      values: initialValues
    }));
    if (nodesToAdd.length === 0) return;

    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const targetId = pendingParentId || selectedNodeIdRef.current;
      
      if (targetId) {
        const target = findNodeById(tree, targetId);
        const targetIsContainer = CONTAINER_TAGS.includes(target?.tag) || (target?.children && target?.children.length > 0);
        if (targetIsContainer) {
          target.children = target.children || [];
          target.children.push(...nodesToAdd);
          setPendingParentId(null);
          return tree;
        }
      }
      setPendingParentId(null);
      return [...tree, ...nodesToAdd];
    });
  };

  const resetToDefaultProps = (id) => {
    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const node = findNodeById(tree, id);
      if (node) {
        let original = null;
        for (const cat of ELEMENT_CATEGORIES) {
          original = cat.elements.find(el => el.type === node.tag && el.label === node.label);
          if (original) break;
        }
        if (original) {
          node.props = { ...(original.defaultProps || { class: '' }) };
          if (!node.isField) node.content = original.defaultContent || '';
        }
      }
      return tree;
    });
  };

  const updateNodeProperty = (id, key, value) => {
    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const node = findNodeById(tree, id);
      if (node) { 
        node.props = node.props || {}; 
        if (value === '' || value === null || value === undefined) {
          delete node.props[key];
        } else {
          node.props[key] = value; 
        }
      }
      return tree;
    });
  };

  const updateNodeField = (id, updates) => {
    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const node = findNodeById(tree, id);
      if (node) Object.assign(node, updates);
      return tree;
    });
  };

  const updateInstanceValue = (instanceId, key, value, valueMode = 'static', extra = {}) => {
    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const node = findNodeById(tree, instanceId);
      if (node) {
        node.values = { ...(node.values || {}), [key]: { ...(node.values?.[key] || {}), mode: valueMode, value, ...extra } };
        applyComponentValues(node.children, node.values);
      }
      return tree;
    });
  };

  const updateInstanceStyles = (id, newStyleData) => {
    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const node = findNodeById(tree, id);
      if (node) {
        node.instanceStyles = newStyleData;
      }
      return tree;
    });
  };

  const removeNode = (id) => {
    const node = findNodeById(layoutTree, id);
    const hasChildren = node?.children && node.children.length > 0;
    
    if (hasChildren) {
      const confirmed = window.confirm(
        `This element has ${node.children.length} child element(s). Are you sure you want to delete it along with all its children?`
      );
      if (!confirmed) return;
    }

    setLayoutTree(prev => deleteNodeById(prev, id));
    setSelectedNodeId(null);
    selectedNodeIdRef.current = null;
  };

  const duplicateNode = (id) => {
    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const loc = findNodeLocation(tree, id);
      if (!loc) return prev;

      const nodeToDuplicate = loc.parent[loc.index];
      
      const cloneWithNewIds = (n) => {
        const newNode = {
          ...n,
          id: Math.random().toString(36).substr(2, 9),
        };
        if (newNode.children) {
          newNode.children = newNode.children.map(cloneWithNewIds);
        }
        return newNode;
      };

      const duplicatedNode = cloneWithNewIds(nodeToDuplicate);
      loc.parent.splice(loc.index + 1, 0, duplicatedNode);
      return tree;
    });
  };

  const quickAddChild = (parentId, type) => {
    // Find the template for 'type'
    let template = null;
    for (const cat of ELEMENT_CATEGORIES) {
      template = cat.elements.find(el => el.type === type);
      if (template) break;
    }
    if (!template) return;

    const newNode = {
      id: Math.random().toString(36).substr(2, 9),
      tag: template.type,
      label: template.label,
      props: { ...(template.defaultProps || {}) },
      content: template.defaultContent || '',
      children: template.defaultChildren ? JSON.parse(JSON.stringify(template.defaultChildren)).map(c => ({...c, id: Math.random().toString(36).substr(2, 9)})) : [],
      isField: template.isField
    };

    setLayoutTree(prev => {
      const tree = deepClone(prev);
      const parent = findNodeById(tree, parentId);
      if (parent) {
        parent.children = parent.children || [];
        parent.children.push(newNode);
      }
      return tree;
    });
  };

  // Helper to collect all fields from a subtree to generate a form schema
  const extractFormSchema = (node) => {
    const schema = {};
    const traverse = (n) => {
      let key = n.fieldLabel ? n.fieldLabel.toLowerCase().replace(/\s+/g, '_').replace(/[^\w]/g, '') : '';
      if (!key && n.fieldMode === 'mapping' && typeof n.content === 'string') {
        key = n.content.toLowerCase().replace(/\s+/g, '_').replace(/[:.]/g, '_').replace(/[^\w]/g, '');
      }
      if (!key && (n.isField || !CONTAINER_TAGS.includes(n.tag))) {
        key = `field_${n.id}`;
      }
      if (key) {
        schema[key] = {
          title: n.fieldLabel || (n.fieldMode === 'mapping' ? `Mapped: ${n.content}` : `${n.tag.toUpperCase()} Field`),
          type: (n.tag === 'img' || n.tag === 'svg') ? 'image' : 'textfield',
          originalTag: n.tag,
          default: { mode: n.fieldMode || 'static', value: n.content || '' }
        };
      }
      if (n.children) n.children.forEach(traverse);
    };
    traverse(node);
    return schema;
  };

  const handleSaveAsComponent = async (targetId = null) => {
    let nodeToSave = null;
    if (targetId) {
      nodeToSave = findNodeById(layoutTree, targetId);
    } else if (selectedNodeId) {
      nodeToSave = findNodeById(layoutTree, selectedNodeId);
    } else if (layoutTree.length === 1) {
      nodeToSave = layoutTree[0];
    }

    if (!nodeToSave) {
      alert('Please select a section or component to save.');
      return;
    }

    const label = prompt('Enter component name:', nodeToSave.label || 'New Component');
    if (!label) return;
    const id = label.toLowerCase().replace(/\s+/g, '_').replace(/[^\w]/g, '');

    const schema = extractFormSchema(nodeToSave);
    const payload = {
      label,
      id,
      layout_tree: JSON.stringify([nodeToSave]),
      form_schema: JSON.stringify(schema)
    };

    try {
      const response = await fetch('/api/ui-builder/component/save', {
        method: 'POST',
        headers: getCsrfHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      });
      const result = await response.json();
      if (result.success) {
        alert('Component saved successfully!');
        // Refresh component list
        window.location.reload(); 
      } else {
        alert('Failed to save component: ' + (result.message || 'Unknown error'));
      }
    } catch (e) {
      console.error(e);
      alert('Network error while saving component.');
    }
  };

  const handleSaveStyle = async (styleData) => {
    try {
      const payload = { ...styleData };
      const response = await fetch('/api/ui-builder/style/save', {
        method: 'POST',
        headers: getCsrfHeaders(),
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      });
      const result = await response.json();
      if (result.success) {
        setCustomStyles(prev => {
          let next = [...prev];
          if (styleData.old_id && styleData.old_id !== styleData.id) {
            next = next.filter(s => s.id !== styleData.old_id);
          }
          const index = next.findIndex(s => s.id === styleData.id);
          if (index > -1) {
            next[index] = { ...next[index], ...styleData };
          } else {
            next.push({ ...styleData });
          }
          return next;
        });

        // Update any components in layoutTree that used the old class name
        if (styleData.old_id && styleData.old_id !== styleData.id) {
          setLayoutTree(prev => {
            const tree = deepClone(prev);
            const oldClass = `uib-${styleData.old_id}`;
            const newClass = `uib-${styleData.id}`;
            const updateClasses = (nodes) => {
              nodes.forEach(node => {
                if (node.props && node.props.class) {
                  const classes = node.props.class.split(' ');
                  const classIndex = classes.indexOf(oldClass);
                  if (classIndex !== -1) {
                    classes[classIndex] = newClass;
                    node.props.class = classes.join(' ');
                  }
                }
                if (node.children) updateClasses(node.children);
              });
            };
            updateClasses(tree);
            return tree;
          });
          
          // Update currentStyle if it was the one being edited
          if (currentStyle && currentStyle.id === styleData.old_id) {
            setCurrentStyle({ ...styleData });
          }
        }
        alert('Style saved!');
      }
    } catch (err) {
      alert('Failed to save style');
    }
  };

  const handleSavePage = () => {
    if (mode === 'composer' && externalSavePage) {
      // In composer mode, use the external save handler which triggers Drupal form submission
      externalSavePage();
    } else {
      // In architect mode, click the Drupal form submit button
      const saveBtn = document.querySelector('input[id^="edit-submit"]');
      if (saveBtn) {
        saveBtn.click();
      } else {
        alert('Layout synced. Click "Save" on the Drupal page to persist changes.');
      }
    }
  };

  const selectedNode = selectedNodeId ? findNodeById(layoutTree, selectedNodeId) : null;
  const propertiesNode = propertiesOpenId ? findNodeById(layoutTree, propertiesOpenId) : null;
  const selectedComponent = propertiesNode
    ? availableComponents.find(c => c.id === propertiesNode.component_id)
    : null;
  
  // If currentStyle is set, it might be an existing one or a placeholder
  const selectedStyle = currentStyle;

  const customCollisionDetection = (args) => {
    const pointerCollisions = pointerWithin(args);
    const filteredCollisions = pointerCollisions.filter(c => c.id !== args.active.id);
    
    // Prioritize: gap drops > inside drops > direct node drops > canvas-root
    const gapCollisions = filteredCollisions.filter(c => String(c.id).startsWith('gap::'));
    const insideCollisions = filteredCollisions.filter(c => String(c.id).startsWith('inside::'));
    const rootCollision = filteredCollisions.find(c => c.id === 'canvas-root');
    const nodeCollisions = filteredCollisions.filter(c => 
      !String(c.id).startsWith('gap::') && 
      !String(c.id).startsWith('inside::') && 
      c.id !== 'canvas-root'
    );

    // Gaps are the most precise — use the closest one
    if (gapCollisions.length > 0) {
      return closestCenter({
        ...args,
        droppableContainers: args.droppableContainers.filter(container =>
          gapCollisions.some(c => c.id === container.id)
        )
      });
    }

    // Inside container zones
    if (insideCollisions.length > 0) {
      return closestCenter({
        ...args,
        droppableContainers: args.droppableContainers.filter(container =>
          insideCollisions.some(c => c.id === container.id)
        )
      });
    }

    // Direct node drops (legacy fallback)
    if (nodeCollisions.length > 0) {
      return closestCenter({
        ...args,
        droppableContainers: args.droppableContainers.filter(container => 
          nodeCollisions.some(c => c.id === container.id)
        )
      });
    }

    if (rootCollision) return [rootCollision];
    return closestCenter(args);
  };

  const dropAnimation = {
    sideEffects: defaultDropAnimationSideEffects({
      styles: { active: { opacity: '0.5' } },
    }),
  };

  if (mode === 'style') {
    return (
      <div className="ui-builder-style-editor-wrapper style-builder-standalone" style={{ height: '100%' }}>
        <StyleBuilder 
          style={initialStyle}
          onSave={onSaveStyle}
          onBack={onBackStyle}
        />
      </div>
    );
  }

  return (
    <div 
      className={`ui-builder-container mode-${mode}`}
      onKeyDown={(e) => {
        if (e.key === 'Enter' && e.target.tagName.toLowerCase() === 'input') {
          e.preventDefault();
          e.stopPropagation();
          if (e.nativeEvent && e.nativeEvent.stopImmediatePropagation) {
            e.nativeEvent.stopImmediatePropagation();
          }
        }
      }}
    >
      <ActionBar 
        mode={mode} 
        onSavePage={handleSavePage}
        onSaveAsComponent={mode === 'architect' ? null : handleSaveAsComponent}
        onToggleStyles={() => setPropertiesOpenId(propertiesOpenId === 'global-styles' ? null : 'global-styles')}
        onPreview={() => setIsPreviewOpen(true)}
        sidebarOpen={sidebarOpen}
        onToggleSidebar={() => setSidebarOpen(!sidebarOpen)}
      />

      <div className="builder-body">
        {/* Sidebar — inside flex flow so it pushes canvas right */}
        {sidebarOpen && (
          <Sidebar 
            mode={mode}
            availableComponents={availableComponents}
            customStyles={customStyles}
            selectedNodeId={selectedNodeId}
            selectedNode={selectedNode}
            addElement={(el) => { addElement(el); }}
            addComponentInstance={(id) => { addComponentInstance(id); }}
            onSelectStyle={selectStyle}
            onDeselect={() => { 
              setSelectedNodeId(null); 
              setCurrentStyle(null);
              setPropertiesOpenId(null);
              selectedNodeIdRef.current = null; 
            }}
            onClose={() => setSidebarOpen(false)}
          />
        )}

        <main className="ui-builder-canvas">
          <div className="canvas-content" onClick={() => { setSelectedNodeId(null); setCurrentStyle(null); setPropertiesOpenId(null); selectedNodeIdRef.current = null; }}>
            {/* Site Studio-style "Layout canvas" blue header */}
            <div className="ss-canvas-header" onClick={e => e.stopPropagation()}>
              <span className="ss-canvas-header-title">▼ Layout canvas</span>
              <span className="ss-canvas-header-right">
                <span className="ss-canvas-icon" title="Settings"><Settings size={16} strokeWidth={1.5} /></span>
                <span className="ss-canvas-icon" title="Help"><CircleHelp size={16} strokeWidth={1.5} /></span>
              </span>
            </div>

            {/* Add element bar + Options */}
            <div className="ss-canvas-toolbar" onClick={e => e.stopPropagation()}>
              <button 
                type="button" 
                className="ss-canvas-add-btn"
                onClick={() => setSidebarOpen(true)}
                title="Add element"
              >
                <Plus size={16} strokeWidth={2} style={{ marginRight: '4px' }} /> Add
              </button>
              <span style={{ flex: 1 }} />
              <button 
                type="button" 
                className="ss-canvas-options-btn"
                onClick={() => {
                  const newState = !isAllCollapsed;
                  setIsAllCollapsed(newState);
                  setLayoutTree(prev => {
                    const tree = deepClone(prev);
                    const updateAll = (nodes) => {
                      nodes.forEach(n => {
                        n.isCollapsed = newState;
                        if (n.children) updateAll(n.children);
                      });
                    };
                    updateAll(tree);
                    return tree;
                  });
                }}
              >
                {isAllCollapsed ? 'Expand All' : 'Collapse All'}
              </button>
            </div>

            {layoutTree.length === 0 ? (
              <div className="ss-canvas-empty">
                <p>Click <strong>+</strong> or open the Elements panel to start building.</p>
              </div>
            ) : (
              <DragStateContext.Provider value={{ isDraggingGlobal }}>
              <DndContext 
                sensors={sensors} 
                collisionDetection={customCollisionDetection} 
                onDragStart={handleDragStart}
                onDragOver={handleDragOver}
                onDragEnd={handleRootDragEnd}
                measuring={{ droppable: { strategy: MeasuringStrategy.Always } }}
              >
                  <CanvasRoot 
                    nodes={layoutTree} 
                    selectedId={selectedNodeId} 
                    onSelect={selectNode}
                    onOpenProperties={openProperties}
                    onDuplicate={duplicateNode}
                    onDelete={removeNode}
                    onQuickAdd={quickAddChild}
                    onStartTargetedAdd={startTargetedAdd}
                    onSaveAsComponent={handleSaveAsComponent}
                    pendingParentId={pendingParentId}
                    availableComponents={availableComponents}
                  />

                <DragOverlay dropAnimation={dropAnimation}>
                  {activeNode ? (
                    <NodeCard
                      node={activeNode}
                      mode={mode}
                      selectedId={null}
                      onSelect={() => {}}
                      onQuickAdd={() => {}}
                      availableComponents={availableComponents}
                      isOverlay
                    />
                  ) : null}
                </DragOverlay>
              </DndContext>
              </DragStateContext.Provider>
            )}
          </div>
        </main>
      </div>

      {/* Properties panel — renders as fixed overlay on double-click */}
      <PropertiesPanel 
        mode={mode}
        selectedNode={propertiesNode}
        selectedNodeId={propertiesOpenId}
        selectedStyle={selectedStyle}
        selectedComponent={selectedComponent}
        updateNodeProperty={updateNodeProperty}
        resetToDefaultProps={resetToDefaultProps}
        removeNode={(id) => { removeNode(id); setPropertiesOpenId(null); }}
        updateNodeField={updateNodeField}
        updateInstanceValue={updateInstanceValue}
        updateInstanceStyles={updateInstanceStyles}
        onSaveStyle={handleSaveStyle}
        onEditInstanceStyle={(style) => setCurrentStyle(style)}
        onDeselect={() => { 
          setPropertiesOpenId(null);
          setSelectedNodeId(null); 
          setCurrentStyle(null);
          selectedNodeIdRef.current = null; 
        }}
        customStyles={customStyles}
      />

      {/* Style Builder Overlay */}
      {currentStyle && (
        <StyleBuilder 
          style={currentStyle}
          onSave={(updatedStyle) => {
            if (updatedStyle.isInstance) {
              updateInstanceStyles(updatedStyle.id, updatedStyle.data);
            } else {
              handleSaveStyle(updatedStyle);
            }
            setCurrentStyle(null);
          }}
          onBack={() => setCurrentStyle(null)}
        />
      )}
      
      {/* Real Preview Overlay */}
      {isPreviewOpen && (
        <PreviewModal 
          nodes={layoutTree} 
          onClose={() => setIsPreviewOpen(false)} 
        />
      )}

      {/* Agentation — visual feedback tool for AI agents */}
      <Agentation endpoint="http://localhost:4747" />
    </div>
  );
}

export default App;
