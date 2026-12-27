import { MOTION, motionDistance } from './tokens.js';

export function initDonationMotion({ gsap, ScrollTrigger, page }) {
  const context = gsap.context(() => {});
  const cleanupTargets = new Set();
  const cleanupActions = [];

  const track = (elements) => {
    elements.filter(Boolean).forEach((element) => {
      element.style.willChange = 'transform, opacity';
      cleanupTargets.add(element);
    });
  };

  const reveal = (elements, options = {}) => {
    const targets = (Array.isArray(elements) ? elements : [elements]).filter(Boolean);
    if (!targets.length) return;
    const {
      trigger = targets[0],
      y = motionDistance(MOTION.distance.md),
      delay = 0,
      stagger = MOTION.stagger.normal,
      start = 'top 86%',
    } = options;
    track(targets);

    context.add(() => {
      gsap.fromTo(targets, { y, opacity: 0 }, {
        y: 0,
        opacity: 1,
        duration: MOTION.duration.normal,
        ease: MOTION.ease.out,
        stagger,
        delay,
        overwrite: 'auto',
        scrollTrigger: { trigger, start, once: true },
        onComplete: () => gsap.set(targets, { clearProps: 'transform,opacity,willChange' }),
      });
    });
  };

  try {
    if (page === 'donation') {
      const grid = document.querySelector('.donation-grid');
      const card = document.querySelector('.donation-grid .donation-card');
      const infoCard = document.querySelector('.donation-grid .donation-info-card');

      if (grid && card && infoCard) {
        reveal([card, infoCard], {
          trigger: grid,
          start: 'top 82%',
          stagger: MOTION.stagger.slow,
        });
      }

      const infoIcon = document.querySelector('.donation-info-icon');
      if (infoIcon) {
        track([infoIcon]);
        context.add(() => {
          gsap.to(infoIcon, {
            y: -6,
            duration: 2.4,
            ease: 'sine.inOut',
            yoyo: true,
            repeat: -1,
          });
        });
      }

      const amounts = document.querySelector('.donation-amounts');
      if (amounts) {
        const onPresetClick = (event) => {
          const button = event.target.closest('[data-donation-preset]');
          if (!button) return;
          context.add(() => {
            gsap.fromTo(button, { scale: 0.95 }, {
              scale: 1,
              duration: 0.3,
              ease: 'back.out(2.4)',
              overwrite: 'auto',
              onComplete: () => gsap.set(button, { clearProps: 'transform' }),
            });
          });
        };
        amounts.addEventListener('click', onPresetClick);
        cleanupActions.push(() => amounts.removeEventListener('click', onPresetClick));

        const presetButtons = [...amounts.querySelectorAll('[data-donation-preset]')];
        if (presetButtons.length) {
          reveal(presetButtons, {
            trigger: amounts,
            y: motionDistance(MOTION.distance.sm),
            start: 'top 94%',
            stagger: MOTION.stagger.fast,
          });
        }
      }

      const infoDivider = document.querySelector('.donation-info-divider');
      if (infoDivider) {
        track([infoDivider]);
        context.add(() => {
          gsap.from(infoDivider, {
            scaleX: 0,
            transformOrigin: 'left center',
            duration: MOTION.duration.slow,
            ease: MOTION.ease.out,
            scrollTrigger: { trigger: infoDivider, start: 'top 88%', once: true },
            onComplete: () => gsap.set(infoDivider, { clearProps: 'transform' }),
          });
        });
      }

      const disclaimer = document.querySelector('.donation-disclaimer');
      if (disclaimer) {
        reveal(disclaimer, {
          y: motionDistance(MOTION.distance.sm),
          start: 'top 96%',
        });
      }
    }

    if (page === 'donation-finish') {
      const finishCard = document.querySelector('.donation-finish-card');
      if (finishCard) {
        const icon = finishCard.querySelector('.donation-finish-icon');
        const content = [...finishCard.querySelectorAll(':scope > p, :scope > h1, :scope > .donation-finish-actions')];
        track([finishCard, icon, ...content]);

        context.add(() => {
          const timeline = gsap.timeline({
            defaults: { ease: MOTION.ease.out },
            onComplete: () => gsap.set([finishCard, icon, ...content].filter(Boolean), {
              clearProps: 'transform,opacity,willChange',
            }),
          });
          timeline
            .from(finishCard, {
              y: motionDistance(MOTION.distance.lg),
              opacity: 0,
              scale: 0.97,
              duration: MOTION.duration.slow,
            })
            .from(icon, {
              scale: 0.55,
              rotate: -14,
              opacity: 0,
              duration: 0.65,
              ease: 'back.out(1.8)',
            }, 0.16)
            .from(content, {
              y: motionDistance(MOTION.distance.sm),
              opacity: 0,
              duration: MOTION.duration.normal,
              stagger: MOTION.stagger.fast,
            }, 0.24);
        });
      }
    }
  } catch (error) {
    context.revert();
    cleanupActions.forEach((cleanup) => cleanup());
    cleanupTargets.forEach((element) => element.style.removeProperty('will-change'));
    throw error;
  }

  return () => {
    cleanupActions.forEach((cleanup) => cleanup());
    context.revert();
    cleanupTargets.forEach((element) => element.style.removeProperty('will-change'));
  };
}
