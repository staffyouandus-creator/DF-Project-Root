(() => {
  'use strict';

  document.querySelectorAll('#mainNav .nav-link').forEach(link => link.addEventListener('click', () => {
    const el = document.getElementById('mainNav');
    if (el && el.classList.contains('show') && window.bootstrap) bootstrap.Collapse.getOrCreateInstance(el).hide();
  }));

  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const motionTargets = [
    ...document.querySelectorAll('.features .feature'),
    ...document.querySelectorAll('.features .section-header'),
    ...document.querySelectorAll('.dynamic-device-preview'),
    ...document.querySelectorAll('.why-us-section .phone-image'),
    ...document.querySelectorAll('.why-us-section .left-align'),
    ...document.querySelectorAll('.services .single-service'),
    ...document.querySelectorAll('.services .section-header'),
    ...document.querySelectorAll('.step-card'),
    ...document.querySelectorAll('.utility-section .utility-card'),
    ...document.querySelectorAll('.contact-card'),
    ...document.querySelectorAll('.guide-feature-card'),
    ...document.querySelectorAll('.df-learning-top.section-header'),
    ...document.querySelectorAll('.df-contact-section-header')
  ];

  const clearMotionState = () => motionTargets.forEach(el => {
    el.classList.remove('motion-item','motion-left','motion-right','motion-bounce','motion-fade');
    el.classList.add('is-visible');
  });

  try {
    if (reduceMotion || !('IntersectionObserver' in window)) {
      clearMotionState();
    } else {
      const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add('is-visible');
          obs.unobserve(entry.target);
        });
      }, {threshold:0.10, rootMargin:'0px 0px -3% 0px'});

      // Progressive enhancement: elements become hidden only after the observer
      // has been successfully created. If this file is missing or blocked, the
      // server-rendered page remains fully visible.
      motionTargets.forEach((el) => {
        el.classList.add('motion-item');
        if (el.closest('.features-left') || el.classList.contains('left-align')) el.classList.add('motion-left');
        if (el.closest('.features-right') || el.classList.contains('phone-image')) el.classList.add('motion-right');
        if (el.classList.contains('feature-phone-column') || el.classList.contains('dynamic-device-preview')) el.classList.add('motion-bounce');
        observer.observe(el);
      });

      // Runtime fail-safe for edge cases in embedded/webview environments.
      setTimeout(() => {
        motionTargets.forEach(el => {
          if (!el.classList.contains('is-visible')) {
            el.classList.add('is-visible');
            observer.unobserve(el);
          }
        });
      }, 3500);
    }
  } catch (err) {
    clearMotionState();
  }


})();
