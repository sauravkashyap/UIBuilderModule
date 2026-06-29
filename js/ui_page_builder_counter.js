/**
 * @file
 * Number counter animation for UI Page Builder.
 */

(function (Drupal, once) {
  'use strict';

  Drupal.behaviors.uiPageBuilderCounter = {
    attach: function (context, settings) {
      // Find all counter elements
      const counters = once('ui-page-builder-counter', '.uib-counter', context);
      
      if (!counters.length) {
        return;
      }

      // Easing function (easeOutExpo) for smoother deceleration at the end
      const easeOutExpo = (t) => {
        return t === 1 ? 1 : 1 - Math.pow(2, -10 * t);
      };

      // Number formatting function
      const formatNumber = (num, separator, decimals) => {
        const fixedNum = num.toFixed(decimals);
        const parts = fixedNum.split('.');
        
        let integerPart = parts[0];
        const decimalPart = parts.length > 1 ? '.' + parts[1] : '';
        
        if (separator === ',') {
          integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        } else if (separator === '.') {
          integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        } else if (separator === ' ') {
          integerPart = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        }
        
        return integerPart + decimalPart;
      };

      const animateCounter = (counterEl) => {
        const valueEl = counterEl.querySelector('.uib-counter-value') || counterEl;

        // The user experienced an issue where target was 7 (the old innerText)
        // instead of their configured big number. We add logging to trace this.
        const getAttr = (attr) => {
          // Check if an ancestor has the attribute (e.g., a reusable component wrapper receiving an instance override)
          const ancestor = counterEl.parentElement ? counterEl.parentElement.closest('[' + attr + ']') : null;
          if (ancestor) {
            return ancestor.getAttribute(attr);
          }
          // Fallback to the element itself
          const val = counterEl.getAttribute(attr);
          return val === null ? null : val;
        };

        const targetAttr = getAttr('data-target');
        let targetStr = (targetAttr || '').replace(/[^\d.-]/g, '');
        if (targetStr === '') {
          targetStr = (valueEl.innerText || '').replace(/[^\d.-]/g, '');
        }
        
        const target = targetStr !== '' ? parseFloat(targetStr) : 100;
        
        const startAttr = getAttr('data-start');
        let startStr = (startAttr || '').replace(/[^\d.-]/g, '');
        const start = startStr !== '' ? parseFloat(startStr) : 0;
        
        const durationAttr = getAttr('data-duration');
        let parsedDuration = 2000;
        if (durationAttr !== null && durationAttr !== '') {
          // Remove commas to safely handle "50,000"
          const cleanAttr = durationAttr.replace(/,/g, '');
          const val = parseFloat(cleanAttr);
          if (!isNaN(val)) {
            // Backward compatibility heuristic:
            // If the value is <= 100, assume it was entered as seconds.
            // If the value is > 100, assume it is a legacy value in milliseconds.
            parsedDuration = val <= 100 ? val * 1000 : val;
          }
        }
        const duration = Math.max(parsedDuration, 100);
        
        const prefix = getAttr('data-prefix') || '';
        const suffix = getAttr('data-suffix') || '';
        const separator = getAttr('data-separator') !== null ? getAttr('data-separator') : ',';
        const decimalsAttr = getAttr('data-decimals');
        const decimals = decimalsAttr !== null && decimalsAttr !== '' ? parseInt(decimalsAttr, 10) : 0;
        const isLoop = getAttr('data-loop') === 'true';

        let startTime = null;

        // Accessibility - Screen readers should just read the final target
        const finalString = prefix + formatNumber(target, separator, decimals) + suffix;
        valueEl.setAttribute('aria-hidden', 'true');
        
        // Add visually hidden text for screen readers if not already there
        let srText = counterEl.querySelector('.sr-only-counter');
        if (!srText) {
          srText = document.createElement('span');
          srText.className = 'sr-only-counter';
          srText.style.position = 'absolute';
          srText.style.width = '1px';
          srText.style.height = '1px';
          srText.style.padding = '0';
          srText.style.margin = '-1px';
          srText.style.overflow = 'hidden';
          srText.style.clip = 'rect(0, 0, 0, 0)';
          srText.style.border = '0';
          counterEl.appendChild(srText);
        }
        srText.innerText = finalString;

        const step = (timestamp) => {
          if (!startTime) startTime = timestamp;
          const progress = Math.min((timestamp - startTime) / duration, 1);
          
          const currentProgress = easeOutExpo(progress);
          const currentNumber = start + (target - start) * currentProgress;
          
          valueEl.innerText = prefix + formatNumber(currentNumber, separator, decimals) + suffix;
          
          if (progress < 1) {
            window.requestAnimationFrame(step);
          } else {
            // Ensure exact final number is reached
            valueEl.innerText = finalString;
            
            if (isLoop) {
              startTime = null;
              window.requestAnimationFrame(step);
            }
          }
        };
        
        window.requestAnimationFrame(step);
      };

      // Set up Intersection Observer
      const observerOptions = {
        root: null,
        rootMargin: '0px',
        threshold: 0.1
      };

      const observer = new IntersectionObserver((entries, observer) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            animateCounter(entry.target);
            
            const triggerOnce = entry.target.getAttribute('data-trigger-once') !== 'false';
            if (triggerOnce) {
              observer.unobserve(entry.target);
            }
          }
        });
      }, observerOptions);

      // Initialize all counters
      counters.forEach(counterEl => {
        // Set initial state before animation
        const valueEl = counterEl.querySelector('.uib-counter-value') || counterEl;
        const getAttr = (attr) => {
          let val = counterEl.getAttribute(attr);
          if (val === null) {
            const closest = counterEl.closest('[' + attr + ']');
            if (closest) {
              val = closest.getAttribute(attr);
            }
          }
          return val === undefined ? null : val;
        };
        const startAttr = getAttr('data-start');
        let startStr = (startAttr || '').replace(/[^\d.-]/g, '');
        const start = startStr !== '' ? parseFloat(startStr) : 0;
        
        const prefix = getAttr('data-prefix') || '';
        const suffix = getAttr('data-suffix') || '';
        const separator = getAttr('data-separator') !== null ? getAttr('data-separator') : ',';
        
        const decimalsAttr = getAttr('data-decimals');
        const decimals = decimalsAttr !== null && decimalsAttr !== '' ? parseInt(decimalsAttr, 10) : 0;
        
        // Always store the original text content as the target (prioritizing WYSIWYG)
        const originalTarget = (valueEl.innerText || '').replace(/[^\d.-]/g, '');
        if (originalTarget !== '') {
          counterEl.setAttribute('data-target', originalTarget);
        }
        
        valueEl.innerText = prefix + formatNumber(start, separator, decimals) + suffix;

        observer.observe(counterEl);
      });
    }
  };

})(Drupal, once);
