window.initIntakeWizard = (root = document) => {
  const form = root.querySelector('[data-intake-wizard]');
  if (!form || form.dataset.intakeInitialized === 'true') return;
  form.dataset.intakeInitialized = 'true';

  const steps = [...form.querySelectorAll('[data-intake-step]')];
  const markers = [...root.querySelectorAll('[data-step-marker]')];
  const nextButtons = [...form.querySelectorAll('[data-step-next]')];
  const backButtons = [...form.querySelectorAll('[data-step-back]')];
  const customerSelect = form.querySelector('[name="customer_id"]');
  const newCustomerFields = form.querySelector('[data-new-customer-fields]');
  const contactType = form.querySelector('[name="contact_type"]');
  const contactValue = form.querySelector('[name="contact_value"]');
  let currentStep = 0;

  // Keep the step index in range and update visibility, progress and keyboard focus.
  const showStep = (index, focusHeading = false) => {
    currentStep = Math.max(0, Math.min(index, steps.length - 1));
    steps.forEach((step, stepIndex) => {
      step.hidden = stepIndex !== currentStep;
      step.setAttribute('aria-hidden', String(stepIndex !== currentStep));
    });
    markers.forEach((marker, markerIndex) => {
      marker.classList.toggle('is-current', markerIndex === currentStep);
      marker.classList.toggle('is-complete', markerIndex < currentStep);
      if (markerIndex === currentStep) marker.setAttribute('aria-current', 'step');
      else marker.removeAttribute('aria-current');
    });
    const count = root.querySelector('[data-step-count]');
    if (count) count.textContent = 'Step ' + (currentStep + 1) + ' of 3';
    if (focusHeading) steps[currentStep].querySelector('h2')?.focus();
    const searchPanel = root.querySelector('.intake-search-panel');
    if (searchPanel) searchPanel.hidden = currentStep !== 0;
  };

  // Only require new-customer details when an existing customer was not selected.
  const updateCustomerFields = () => {
    if (!customerSelect || !newCustomerFields) return;
    const isNew = customerSelect.value === '';
    newCustomerFields.hidden = !isNew;
    newCustomerFields.querySelectorAll('[data-new-customer-required]').forEach((field) => {
      field.required = isNew;
    });
  };

  const updateContactType = () => {
    if (!contactType || !contactValue) return;
    const isEmail = contactType.value === 'EMAIL';
    contactValue.type = isEmail ? 'email' : 'tel';
    contactValue.autocomplete = isEmail ? 'email' : 'tel';
    contactValue.placeholder = isEmail ? 'name@example.com' : '09xx xxx xxxx';
  };

  // Read-only suggestions are sourced from issued devices in the actor's assigned branches.
  const suggestionStates = new WeakMap();
  const clearSuggestions = (input) => {
    const list = document.getElementById(input.getAttribute('list'));
    if (list) list.replaceChildren();
  };
  const scheduleSuggestions = (input) => {
    const kind = input.dataset.intakeSuggest;
    const term = input.value.trim();
    const device = input.closest('[data-intake-device]');
    const make = device?.querySelector('[data-intake-suggest="make"]')?.value.trim() || '';
    let state = suggestionStates.get(input);
    if (!state) {
      state = { timer: null, controller: null };
      suggestionStates.set(input, state);
    }
    clearTimeout(state.timer);
    state.controller?.abort();
    if (term.length < 2 || (kind === 'model' && !make)) {
      clearSuggestions(input);
      return;
    }
    state.timer = window.setTimeout(async () => {
      const controller = new AbortController();
      state.controller = controller;
      const params = new URLSearchParams({ kind, q: term });
      if (kind === 'model') params.set('make', make);
      try {
        const response = await fetch('intake_suggestions.php?' + params.toString(), {
          credentials: 'same-origin',
          headers: { Accept: 'application/json' },
          signal: controller.signal,
        });
        if (!response.ok) return;
        const payload = await response.json();
        if (controller.signal.aborted || input.value.trim() !== term) return;
        const list = document.getElementById(input.getAttribute('list'));
        if (!list) return;
        list.replaceChildren();
        if (Array.isArray(payload.suggestions)) {
          payload.suggestions.forEach((value) => {
            if (typeof value !== 'string') return;
            const option = document.createElement('option');
            option.value = value;
            list.append(option);
          });
        }
      } catch (error) {
        if (error.name !== 'AbortError') clearSuggestions(input);
      }
    }, 220);
  };
  form.querySelectorAll('[data-intake-suggest]').forEach((input) => {
    input.addEventListener('input', () => scheduleSuggestions(input));
  });
  form.querySelectorAll('[data-intake-suggest="make"]').forEach((makeInput) => {
    makeInput.addEventListener('input', () => {
      const device = makeInput.closest('[data-intake-device]');
      const modelInput = device?.querySelector('[data-intake-suggest="model"]');
      if (modelInput) scheduleSuggestions(modelInput);
    });
  });

  const updateDeviceOther = (device) => {
    const typeSelect = device.querySelector('[data-device-type]');
    const otherInput = device.querySelector('[data-device-other]');
    const otherWrap = device.querySelector('[data-device-other-wrap]');
    if (!typeSelect || !otherInput) return;
    const isOther = typeSelect.value === 'Other';
    otherInput.required = isOther;
    otherInput.disabled = !isOther;
    if (otherWrap) otherWrap.hidden = !isOther;
  };
  form.querySelectorAll('[data-intake-device]').forEach((device) => {
    updateDeviceOther(device);
    device.querySelector('[data-device-type]')?.addEventListener('change', () => updateDeviceOther(device));
  });

  form.querySelectorAll('[data-prefill-device]').forEach((button) => {
    button.addEventListener('click', (event) => {
      const firstDevice = form.querySelector('[data-intake-device]');
      if (!firstDevice) return;
      event.preventDefault();
      const typeSelect = firstDevice.querySelector('[data-device-type]');
      const otherInput = firstDevice.querySelector('[data-device-other]');
      const makeInput = firstDevice.querySelector('[data-device-field="make"]');
      const modelInput = firstDevice.querySelector('[data-device-field="model"]');
      const serialInput = firstDevice.querySelector('[data-device-field="serial_number"]');
      const targetType = button.dataset.prefillType || '';
      if (typeSelect) {
        const hasOption = [...typeSelect.options].some((opt) => opt.value === targetType && targetType !== '');
        if (hasOption) {
          typeSelect.value = targetType;
          if (otherInput) otherInput.value = '';
        } else if (targetType !== '') {
          typeSelect.value = 'Other';
          if (otherInput) otherInput.value = targetType;
        }
        updateDeviceOther(firstDevice);
      }
      if (makeInput) makeInput.value = button.dataset.prefillMake || '';
      if (modelInput) modelInput.value = button.dataset.prefillModel || '';
      if (serialInput) serialInput.value = button.dataset.prefillSerial || '';
      const status = form.querySelector('[data-prefill-status]');
      if (status) {
        status.hidden = false;
        status.textContent = 'Device 1 filled from customer history.';
      }
      makeInput?.focus();
    });
  });

  // The server repeats all checks. This only helps staff correct mistakes sooner.
  const validateStep = (index) => {
    for (const device of steps[index].querySelectorAll('[data-intake-device]')) {
      const make = device.querySelector('[data-device-field="make"]');
      const model = device.querySelector('[data-device-field="model"]');
      make.setCustomValidity(make.value.trim() || model.value.trim() ? '' : 'Enter a brand or model.');
      updateDeviceOther(device);

      for (const group of device.querySelectorAll('[data-device-choices]')) {
        const selected = [...group.querySelectorAll('input:checked')].map((input) => input.value);
        const details = group.querySelector('textarea');
        let message = '';
        if (!selected.length && !details.value.trim())
          message = 'Select an option or add a short description.';
        if (selected.includes('Other') && !details.value.trim())
          message = 'Please describe Other briefly.';
        if (group.dataset.deviceChoices === 'conditions' &&
            selected.includes('No visible damage') && selected.length > 1)
          message = 'Choose No visible damage by itself, or select the observed damage.';
        details.setCustomValidity(message);
      }
    }
    const requiredFields = [...steps[index].querySelectorAll('input, select, textarea')].filter(
      (field) => !field.disabled && !field.closest('[hidden]')
    );
    const firstInvalid = requiredFields.find((field) => !field.checkValidity());
    if (!firstInvalid) return true;
    firstInvalid.reportValidity();
    firstInvalid.focus();
    return false;
  };

  nextButtons.forEach((button) => {
    button.addEventListener('click', () => {
      updateCustomerFields();
      if (validateStep(currentStep)) showStep(currentStep + 1, true);
    });
  });
  backButtons.forEach((button) => {
    button.addEventListener('click', () => showStep(currentStep - 1, true));
  });

  customerSelect?.addEventListener('change', updateCustomerFields);
  contactType?.addEventListener('change', updateContactType);

  // Enter in the customer step advances instead of submitting hidden fields.
  form.addEventListener('submit', (event) => {
    const intent = event.submitter?.value;
    if (intent === 'search-customer' || intent === 'select-customer') return;
    if (currentStep === 1 && (intent === 'add-device' || intent?.startsWith('remove-device-') || intent?.startsWith('prefill-device-'))) return;
    updateCustomerFields();
    if (currentStep === 0) {
      event.preventDefault();
      if (validateStep(0)) showStep(1, true);
      return;
    }
    if (!validateStep(currentStep)) event.preventDefault();
    // A valid submission opens server-side review; it cannot save a draft yet.
  });
  form.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' || event.isComposing || event.target.tagName !== 'INPUT' ||
        !['text', 'email', 'tel'].includes(event.target.type)) return;
    event.preventDefault();
    updateCustomerFields();
    if (currentStep === 0) {
      if (validateStep(0)) showStep(1, true);
    } else {
      form.requestSubmit(form.querySelector('[value="review"]'));
    }
  });
  [...nextButtons, ...backButtons].forEach((button) => {
    button.hidden = false;
  });

  updateCustomerFields();
  updateContactType();
  showStep(form.dataset.startStep === "1" ? 1 : 0);
};

window.initIntakeWizard(document);
