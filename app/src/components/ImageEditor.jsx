import { useState } from 'react';
import { MediaLibraryModal } from './MediaLibraryModal';

export function ImageEditor({ mode, value, onUpdate, accept = 'image/*,.svg', label = 'Image' }) {
  const [isModalOpen, setIsModalOpen] = useState(false);
  
  const images = Array.isArray(value) ? value : (value ? [value] : []);

  return (
    <div className="field-editor-wrapper image-editor">
      <div className="field-mode-toggle">
        <button type="button" className={`mode-btn ${mode === 'static' ? 'active' : ''}`} onClick={() => onUpdate(value, 'static')}>Static</button>
        <button type="button" className={`mode-btn ${mode === 'mapping' ? 'active' : ''}`} onClick={() => onUpdate(value, 'mapping')}>Mapping</button>
      </div>
      
      <div className="field-input-container">
        {mode === 'mapping' ? (
          <div className="input-with-prefix">
            <span className="prefix">[</span>
            <input 
              type="text" 
              className="mapping-source-input" 
              value={typeof value === 'string' ? value : ''} 
              placeholder="field_image_mapping" 
              onChange={e => onUpdate(e.target.value, 'mapping')} 
              onKeyDown={(e) => {
                if (e.key === 'Enter') {
                  e.preventDefault();
                  e.stopPropagation();
                  if (e.nativeEvent && e.nativeEvent.stopImmediatePropagation) {
                    e.nativeEvent.stopImmediatePropagation();
                  }
                }
              }}
            />
            <span className="prefix">]</span>
          </div>
        ) : (
          <div className="image-static-controls">
            <div className="image-preview-grid">
              {images.length > 0 ? images.map((img, i) => (
                <div key={i} className="image-preview-item">
                  {img?.match(/\.(mp4|webm|ogg)$/i) ? (
                    <video src={img} controls style={{ width: '100%', borderRadius: '4px' }} />
                  ) : (
                    <img src={img} alt="Preview" />
                  )}
                  <button type="button" className="remove-img" onClick={() => {
                    const newImgs = images.filter((_, idx) => idx !== i);
                    const finalVal = newImgs.length === 0 ? '' : (newImgs.length === 1 ? newImgs[0] : newImgs);
                    onUpdate(finalVal, 'static');
                  }}>× </button>
                </div>
              )) : (
                <div className="image-placeholder">
                  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" style={{ marginBottom: '8px', opacity: 0.5 }}>
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                    <polyline points="21 15 16 10 5 21"></polyline>
                  </svg>
                  <span>No {label.toLowerCase()} selected</span>
                </div>
              )}
            </div>
            
            <button type="button" className="upload-btn" onClick={() => setIsModalOpen(true)}>
              {images.length > 0 ? `Change / Add ${label}` : `Select / Upload ${label}`}
            </button>
          </div>
        )}
      </div>

      <MediaLibraryModal 
        isOpen={isModalOpen} 
        onClose={() => setIsModalOpen(false)} 
        accept={accept}
        onSelect={(url) => {
          onUpdate(url, 'static');
          setIsModalOpen(false);
        }} 
      />
    </div>
  );
}
