import React from 'react';

export function PreviewRenderer({ nodes }) {
  if (!nodes || !Array.isArray(nodes)) return null;

  return nodes.map((node, index) => {
    if (typeof node === 'string') {
      return <React.Fragment key={index}>{node}</React.Fragment>;
    }

    const Tag = node.tag || node.type || 'div';
    const props = { ...node.props } || {};
    
    // Convert 'class' to 'className' for React
    if (props.class) {
      props.className = props.class;
      delete props.class;
    }
    
    // React Error 62: style prop must be an object
    if (typeof props.style === 'string') {
      const styleObj = {};
      props.style.split(';').forEach(rule => {
        const [key, val] = rule.split(':');
        if (key && val) {
          const camelKey = key.trim().replace(/-([a-z])/g, g => g[1].toUpperCase());
          styleObj[camelKey] = val.trim();
        }
      });
      props.style = styleObj;
    }

    // Add unique key
    // For counters, we need to force a re-render when properties change
    // so the vanilla JS animation re-triggers
    if (props.className && typeof props.className === 'string' && props.className.includes('uib-counter')) {
      props.key = `${node.id || index}_${props['data-target']}_${props['data-start']}_${props['data-duration']}_${props['data-decimals']}_${props['data-prefix']}_${props['data-suffix']}_${props['data-separator']}`;
    } else {
      props.key = node.id || index;
    }

    // Handle SVG specifically
    if (Tag === 'svg' && node.content) {
      return (
        <svg 
          {...props} 
          dangerouslySetInnerHTML={{ __html: node.content }} 
        />
      );
    }

    // Handle background image or other specific styles handled in NodeCard
    // Normally props.style might need to be converted to React style object
    // if it's a string, but usually in this builder it seems styles are classes
    // or we might need a basic parser. Let's assume props are already React-friendly.

    const VOID_ELEMENTS = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'];
    
    if (VOID_ELEMENTS.includes(Tag.toLowerCase())) {
      if (Tag.toLowerCase() === 'img' && node.content && !props.src) {
        props.src = node.content;
      }
      return <Tag {...props} />;
    }

    // Handle video, audio, iframe where content might be the URL
    if (['video', 'audio', 'iframe', 'source'].includes(Tag.toLowerCase()) && node.content && !props.src) {
      // If the content is just a URL string and not HTML tags
      if (typeof node.content === 'string' && !node.content.trim().startsWith('<')) {
        props.src = node.content;
        delete node.content;
      }
    }

    // If node has content (text or HTML) and no children
    if (node.content && (!node.children || node.children.length === 0)) {
      // For number counters, dynamically display the final target in the builder
      if (props.className && typeof props.className === 'string' && props.className.includes('uib-counter')) {
        let targetStr = props['data-target'] !== undefined ? String(props['data-target']) : '';
        if (!targetStr && typeof node.content === 'string') {
          targetStr = node.content.replace(/[^\d.-]/g, '');
        }
        const target = parseFloat(targetStr) || 0;
        const decimals = parseInt(props['data-decimals'], 10) || 0;
        const prefix = props['data-prefix'] || '';
        const suffix = props['data-suffix'] || '';
        let separator = props['data-separator'];
        if (separator === undefined) separator = ',';
        
        let integerPart = target.toFixed(decimals).split('.')[0];
        const decimalPart = decimals > 0 ? '.' + target.toFixed(decimals).split('.')[1] : '';
        
        if (separator === ',') integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        else if (separator === '.') integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        else if (separator === ' ') integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        
        return <Tag {...props}>{prefix + integerPart + decimalPart + suffix}</Tag>;
      }

      if (typeof node.content === 'string' && node.content.trim().startsWith('<')) {
        return <Tag {...props} dangerouslySetInnerHTML={{ __html: node.content }} />;
      }
      return <Tag {...props}>{node.content}</Tag>;
    }

    // Handle children recursively
    return (
      <Tag {...props}>
        {node.children && node.children.length > 0 && (
          <PreviewRenderer nodes={node.children} />
        )}
      </Tag>
    );
  });
}
