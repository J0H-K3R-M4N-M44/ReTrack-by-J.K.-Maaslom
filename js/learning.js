'use strict';

(() => {
  const practice = document.querySelector('#practice');
  if (!practice) return;

  const start = practice.querySelector('#practice-start');
  const complete = practice.querySelector('#practice-complete');
  const progress = practice.querySelector('#practice-progress-bar');
  const progressLabel = practice.querySelector('#practice-progress-label');
  const steps = [...practice.querySelectorAll('.practice-step')];
  if (!start || !complete || !steps.length) return;

  let current = 0;
  let completed = new Set();

  function updateProgress() {
    if (progress) progress.value = completed.size;
    if (progressLabel) {
      progressLabel.textContent = completed.size === steps.length
        ? 'All steps complete'
        : `${completed.size} of ${steps.length} steps complete`;
    }
    steps.forEach((step, index) => {
      const back = step.querySelector('.practice-back');
      if (back) back.hidden = index === 0;
    });
  }

  function showStep(index) {
    current = index;
    steps.forEach((step, stepIndex) => { step.hidden = stepIndex !== current; });
    const step = steps[current];
    const next = step.querySelector('.practice-next');
    if (next) next.hidden = !completed.has(current);
    updateProgress();
    step.querySelector('h3')?.focus();
  }

  start.hidden = false;
  start.addEventListener('click', () => {
    completed = new Set();
    complete.hidden = true;
    steps.forEach((step) => {
      step.hidden = true;
      const feedback = step.querySelector('.practice-feedback');
      if (feedback) feedback.textContent = '';
      const form = step.querySelector('.practice-form');
      if (form) {
        form.reset();
        for (const control of form.elements) control.disabled = false;
      }
      const result = step.querySelector('.practice-result');
      if (result) result.hidden = true;
      const hint = step.querySelector('.practice-hint');
      if (hint) hint.open = false;
      const next = step.querySelector('.practice-next');
      if (next) next.hidden = true;
      for (const choice of step.querySelectorAll('[data-answer]')) {
        choice.removeAttribute('aria-disabled');
      }
    });
    start.textContent = 'Restart practice';
    showStep(0);
  });

  function showFeedback(step, correct) {
    const feedback = step.querySelector('.practice-feedback');
    if (feedback) {
      feedback.textContent = (correct ? 'Correct. ' : 'Try again. ') +
        (feedback.dataset.explanation || '');
    }
    if (correct) {
      completed.add(current);
      const next = step.querySelector('.practice-next');
      if (next) next.hidden = false;
      updateProgress();
    }
  }

  practice.addEventListener('submit', (event) => {
    const form = event.target.closest('.practice-form');
    if (!form) return;
    event.preventDefault();

    const step = steps[current];
    if (!step?.contains(form)) return;
    const controls = [...form.querySelectorAll('[data-expected]')];
    const correct = controls.length > 0 && controls.every((control) => {
      const value = control.value.trim();
      if (control.inputMode === 'decimal') {
        return /^[0-9]+(?:[.][0-9]{1,2})?$/.test(value) &&
          Number(value) === Number(control.dataset.expected);
      }
      return value.toUpperCase() === control.dataset.expected.toUpperCase();
    });

    showFeedback(step, correct);
    if (correct) {
      const result = step.querySelector('.practice-result');
      if (result) {
        result.hidden = false;
        result.focus();
      }
      for (const control of form.elements) control.disabled = true;
    }
  });

  practice.addEventListener('click', (event) => {
    const step = steps[current];
    if (!step || !step.contains(event.target)) return;

    const back = event.target.closest('.practice-back');
    if (back && current > 0) {
      showStep(current - 1);
      return;
    }

    const choice = event.target.closest('[data-answer]');
    if (choice && !choice.hasAttribute('aria-disabled')) {
      const correct = choice.dataset.answer === 'correct';
      showFeedback(step, correct);
      if (correct) {
        for (const answer of step.querySelectorAll('[data-answer]')) {
          answer.setAttribute('aria-disabled', 'true');
        }
      }
      return;
    }

    if (event.target.closest('.practice-next') && completed.has(current)) {
      if (current < steps.length - 1) {
        showStep(current + 1);
      } else {
        complete.hidden = false;
        start.textContent = 'Replay practice';
        updateProgress();
        complete.focus();
      }
    }
  });

  updateProgress();
})();
