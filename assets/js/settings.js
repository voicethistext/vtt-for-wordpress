(function() {
    const providerSelect = document.getElementById('provider_id');
    const modelSelect = document.getElementById('model_id');
    const voiceSelect = document.getElementById('voice_id');
    const modelSpinner = document.getElementById('model_spinner');
    const voiceSpinner = document.getElementById('voice_spinner');
    const playerModeSelect = document.getElementById('player_mode');
    const toggleModeOptions = document.querySelectorAll('.toggle-mode-options');
    const nonce = vttSettings.nonce;

    // Toggle mode options visibility
    if (playerModeSelect) {
        playerModeSelect.addEventListener('change', function() {
            const isToggle = this.value === 'toggle';
            toggleModeOptions.forEach(row => {
                row.style.display = isToggle ? '' : 'none';
            });
        });
    }

    if (!providerSelect || !modelSelect || !voiceSelect || !modelSpinner || !voiceSpinner) {
        return;
    }

    providerSelect.addEventListener('change', async function() {
        const providerId = this.value;

        // Reset selects
        modelSelect.innerHTML = '<option value="">' + vttSettings.i18n.useProviderDefault + '</option>';
        voiceSelect.innerHTML = '<option value="">' + vttSettings.i18n.selectVoice + '</option>';

        if (!providerId) {
            modelSelect.disabled = true;
            voiceSelect.disabled = true;
            return;
        }

        // Show spinners
        modelSpinner.classList.add('is-active');
        voiceSpinner.classList.add('is-active');
        modelSelect.disabled = true;
        voiceSelect.disabled = true;

        try {
            const [voices, models] = await Promise.all([
                fetchData('vtt_get_provider_voices', providerId),
                fetchData('vtt_get_provider_models', providerId)
            ]);

            // Populate models
            models.forEach(model => {
                const option = document.createElement('option');
                option.value = model.id;
                option.textContent = model.label;
                modelSelect.appendChild(option);
            });

            // Populate voices
            voices.forEach(voice => {
                const option = document.createElement('option');
                option.value = voice.id;
                option.textContent = voice.label;
                voiceSelect.appendChild(option);
            });

            modelSelect.disabled = false;
            voiceSelect.disabled = false;
        } catch (error) {
            console.error('Error fetching provider data:', error);
        }

        // Hide spinners
        modelSpinner.classList.remove('is-active');
        voiceSpinner.classList.remove('is-active');
    });

    async function fetchData(action, providerId) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('provider_id', providerId);
        formData.append('nonce', nonce);

        const response = await fetch(ajaxurl, {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.success) {
            return action.includes('voices') ? data.data.voices : data.data.models;
        }
        return [];
    }
})();
