(function () {
	'use strict';

	const STEP_INTERVAL_MS = 1400;
	const STEPS = [
		'Preparing prompt...',
		'Sending request to provider...',
		'Generating structured article...',
		'Formatting WordPress content...',
		'Saving draft...',
		'Draft created successfully.',
	];

	let activeStep = 0;
	let stepTimer = null;
	let form = null;
	let statusBlock = null;
	let stepsList = null;
	let message = null;

	function init() {
		initGenerateForm();
		initProviderTest();
	}

	function initGenerateForm() {
		form = document.getElementById('draftlift-ai-generate-form');

		if (!form) {
			return;
		}

		statusBlock = form.querySelector('.dla-generation-status');
		stepsList = statusBlock ? statusBlock.querySelector('.dla-generation-status__steps') : null;
		message = statusBlock ? statusBlock.querySelector('.dla-generation-status__message') : null;

		form.addEventListener('submit', handleSubmit);
	}

	function initProviderTest() {
		const settingsForm = document.getElementById('draftlift-ai-settings-form');
		const testButton = document.getElementById('draftlift-ai-test-provider');
		const testResult = document.getElementById('draftlift-ai-provider-test-result');

		if (!settingsForm || !testButton || !testResult) {
			return;
		}

		testButton.addEventListener('click', function () {
			handleProviderTest(settingsForm, testButton, testResult);
		});
	}

	function hasStatusUi() {
		return Boolean(statusBlock && stepsList && message);
	}

	function clearElement(element) {
		while (element && element.firstChild) {
			element.removeChild(element.firstChild);
		}
	}

	function createStep(label, index) {
		const item = document.createElement('li');
		const marker = document.createElement('span');
		const text = document.createElement('span');

		item.className = 'dla-generation-status__step is-pending';
		item.dataset.stepIndex = String(index);

		marker.className = 'dla-generation-status__marker';
		marker.setAttribute('aria-hidden', 'true');
		marker.textContent = '○';

		text.className = 'dla-generation-status__text';
		text.textContent = label;

		item.appendChild(marker);
		item.appendChild(text);

		return item;
	}

	function renderSteps() {
		if (!hasStatusUi()) {
			return;
		}

		clearElement(stepsList);

		STEPS.forEach(function (step, index) {
			stepsList.appendChild(createStep(step, index));
		});
	}

	function setStepState(index, state) {
		if (!hasStatusUi()) {
			return;
		}

		const item = stepsList.querySelector('[data-step-index="' + index + '"]');

		if (!item) {
			return;
		}

		const marker = item.querySelector('.dla-generation-status__marker');

		item.className = 'dla-generation-status__step is-' + state;

		if (marker) {
			marker.textContent = markerForState(state);
		}
	}

	function markerForState(state) {
		if (state === 'active') {
			return '●';
		}

		if (state === 'complete') {
			return '✓';
		}

		if (state === 'error') {
			return '!';
		}

		return '○';
	}

	function resetStatus() {
		window.clearInterval(stepTimer);
		stepTimer = null;
		activeStep = 0;

		if (!hasStatusUi()) {
			return;
		}

		statusBlock.hidden = false;
		statusBlock.classList.remove('has-error', 'has-success');
		clearElement(message);
		renderSteps();
		setStepState(0, 'active');
	}

	function startClientSideStepper() {
		if (!hasStatusUi()) {
			return;
		}

		// This is a local staged loading indicator; the server only returns final success or error.
		stepTimer = window.setInterval(function () {
			if (activeStep >= 4) {
				window.clearInterval(stepTimer);
				stepTimer = null;
				return;
			}

			setStepState(activeStep, 'complete');
			activeStep += 1;
			setStepState(activeStep, 'active');
		}, STEP_INTERVAL_MS);
	}

	function completeAllSteps(editUrl, title) {
		window.clearInterval(stepTimer);
		stepTimer = null;

		if (!hasStatusUi()) {
			return;
		}

		STEPS.forEach(function (_step, index) {
			setStepState(index, 'complete');
		});

		statusBlock.classList.add('has-success');
		renderSuccessMessage(editUrl, title);
	}

	function failCurrentStep(errorMessage) {
		window.clearInterval(stepTimer);
		stepTimer = null;

		if (!hasStatusUi()) {
			return;
		}

		setStepState(activeStep, 'error');
		statusBlock.classList.add('has-error');
		renderErrorMessage(errorMessage);
	}

	function renderSuccessMessage(editUrl, title) {
		const text = document.createElement('span');

		text.textContent = 'Draft created successfully.';
		clearElement(message);
		message.appendChild(text);

		if (editUrl) {
			const separator = document.createTextNode(' ');
			const link = document.createElement('a');

			link.href = editUrl;
			link.textContent = title ? 'Open draft: ' + title : 'Open draft';
			message.appendChild(separator);
			message.appendChild(link);
		}
	}

	function renderErrorMessage(errorMessage) {
		const strong = document.createElement('strong');
		const text = document.createTextNode(' ' + errorMessage);

		strong.textContent = 'Generation failed:';
		clearElement(message);
		message.appendChild(strong);
		message.appendChild(text);
	}

	function handleSubmit(event) {
		event.preventDefault();

		const formData = new FormData(form);
		const submitButton = form.querySelector('[type="submit"]');
		const originalButtonText = submitButton ? submitButton.value : '';

		if (typeof window.ajaxurl === 'undefined') {
			resetStatus();
			failCurrentStep('AJAX endpoint is not available. Reload the page and try again.');
			return;
		}

		formData.append('action', 'draftlift_ai_generate_draft');
		formData.append('nonce', formData.get('draftlift_ai_generate_nonce') || '');

		if (submitButton) {
			submitButton.setAttribute('disabled', 'disabled');
			submitButton.value = 'Generating...';
		}

		resetStatus();
		startClientSideStepper();

		window
			.fetch(window.ajaxurl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData,
			})
			.then(function (response) {
				return response.json();
			})
			.then(function (response) {
				if (!response || !response.success) {
					throw new Error(
						response && response.data && response.data.message
							? response.data.message
							: 'Draft generation failed.'
					);
				}

				if (!response.data || typeof response.data.edit_url !== 'string' || response.data.edit_url === '') {
					throw new Error('Draft was created, but the edit link was missing.');
				}

				const title = response.data.title ? response.data.title : 'draft';

				completeAllSteps(response.data.edit_url, title);
			})
			.catch(function (error) {
				failCurrentStep(error.message);
			})
			.finally(function () {
				if (submitButton) {
					submitButton.removeAttribute('disabled');
					submitButton.value = originalButtonText;
				}
			});
	}

	function handleProviderTest(settingsForm, testButton, testResult) {
		const ajaxUrl = window.draftLiftAIAdmin && window.draftLiftAIAdmin.ajaxUrl ? window.draftLiftAIAdmin.ajaxUrl : window.ajaxurl;
		const nonce = window.draftLiftAIAdmin && window.draftLiftAIAdmin.providerTestNonce ? window.draftLiftAIAdmin.providerTestNonce : '';
		const originalButtonText = testButton.textContent;
		const formData = new FormData(settingsForm);

		if (!ajaxUrl || !nonce) {
			renderProviderTestResult(testResult, 'error', 'Provider connection failed.');
			return;
		}

		formData.append('action', 'draftlift_ai_test_provider');
		formData.append('nonce', nonce);

		testButton.setAttribute('disabled', 'disabled');
		testButton.textContent = 'Testing...';
		renderProviderTestResult(testResult, 'loading', 'Testing provider connection...');

		window
			.fetch(ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData,
			})
			.then(function (response) {
				return response.json();
			})
			.then(function (response) {
				if (!response || !response.success) {
					throw new Error(
						response && response.data && response.data.message
							? response.data.message
							: 'Provider connection failed.'
					);
				}

				renderProviderTestResult(
					testResult,
					'success',
					response.data && response.data.message ? response.data.message : 'Connection successful.'
				);
			})
			.catch(function (error) {
				renderProviderTestResult(testResult, 'error', error.message);
			})
			.finally(function () {
				testButton.removeAttribute('disabled');
				testButton.textContent = originalButtonText;
			});
	}

	function renderProviderTestResult(container, state, text) {
		container.className = 'dla-provider-test__result is-' + state;
		container.textContent = text;
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
