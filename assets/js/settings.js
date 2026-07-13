(function () {
    'use strict';

    var settings = window.vttSettings || {};
    var ajaxUrl = settings.ajaxUrl || window.ajaxurl;
    var nonce = settings.nonce || '';
    var i18n = settings.i18n || {};

    var providerSelect = document.getElementById('provider_id');
    var modelSelect = document.getElementById('model_id');
    var voiceSelect = document.getElementById('voice_id');
    var modelSpinner = document.getElementById('model_spinner');
    var voiceSpinner = document.getElementById('voice_spinner');
    var playerModeSelect = document.getElementById('player_mode');
    var toggleModeOptions = document.querySelectorAll('.toggle-mode-options');
    var projectSelect = document.getElementById('project_id');
    var createProjectBtn = document.getElementById('vtt-create-project');
    var projectSpinner = document.getElementById('project_spinner');
    var projectFeedback = document.getElementById('vtt-project-feedback');

    // Toggle mode options visibility
    if (playerModeSelect) {
        playerModeSelect.addEventListener('change', function () {
            var isToggle = this.value === 'toggle';
            toggleModeOptions.forEach(function (row) {
                row.style.display = isToggle ? '' : 'none';
            });
        });
    }

    function setProjectFeedback(message, isError) {
        if (!projectFeedback) {
            if (message) {
                window.alert(message);
            }
            return;
        }

        if (!message) {
            projectFeedback.hidden = true;
            projectFeedback.textContent = '';
            projectFeedback.style.display = 'none';
            return;
        }

        projectFeedback.hidden = false;
        projectFeedback.style.display = 'block';
        projectFeedback.textContent = message;
        projectFeedback.style.color = isError ? '#b32d2e' : '#1d2327';
    }

    if (createProjectBtn) {
        createProjectBtn.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (!ajaxUrl || !nonce) {
                setProjectFeedback(i18n.createProjectError || 'Could not create project.', true);
                return;
            }

            createProjectBtn.disabled = true;
            if (projectSpinner) {
                projectSpinner.classList.add('is-active');
            }
            setProjectFeedback('', false);

            var formData = new FormData();
            formData.append('action', 'vtt_create_project');
            formData.append('nonce', nonce);
            formData.append('name', settings.siteName || '');
            formData.append('url', settings.siteUrl || '');

            fetch(ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data };
                    });
                })
                .then(function (result) {
                    var data = result.data;

                    if (!data || !data.success || !data.data || !data.data.project) {
                        var message =
                            data && data.data && data.data.message
                                ? data.data.message
                                : i18n.createProjectError || 'Could not create project.';
                        setProjectFeedback(message, true);
                        return;
                    }

                    var project = data.data.project;

                    if (projectSelect) {
                        var option = null;
                        for (var i = 0; i < projectSelect.options.length; i++) {
                            if (projectSelect.options[i].value === project.id) {
                                option = projectSelect.options[i];
                                break;
                            }
                        }

                        if (!option) {
                            option = document.createElement('option');
                            option.value = project.id;
                            option.textContent = project.url
                                ? project.name + ' (' + project.url + ')'
                                : project.name;
                            projectSelect.appendChild(option);
                        }

                        projectSelect.value = project.id;
                    }

                    setProjectFeedback(
                        i18n.createProjectSuccess ||
                            'Project created and selected. Save settings if you changed other options.',
                        false
                    );
                })
                .catch(function (error) {
                    console.error('Error creating project:', error);
                    setProjectFeedback(i18n.createProjectError || 'Could not create project.', true);
                })
                .finally(function () {
                    createProjectBtn.disabled = false;
                    if (projectSpinner) {
                        projectSpinner.classList.remove('is-active');
                    }
                });
        });
    }

    if (!providerSelect || !modelSelect || !voiceSelect || !modelSpinner || !voiceSpinner) {
        return;
    }

    providerSelect.addEventListener('change', function () {
        var providerId = this.value;

        modelSelect.innerHTML =
            '<option value="">' + (i18n.useProviderDefault || 'Use provider default') + '</option>';
        voiceSelect.innerHTML =
            '<option value="">' + (i18n.selectVoice || 'Select a voice') + '</option>';

        if (!providerId) {
            modelSelect.disabled = true;
            voiceSelect.disabled = true;
            return;
        }

        modelSpinner.classList.add('is-active');
        voiceSpinner.classList.add('is-active');
        modelSelect.disabled = true;
        voiceSelect.disabled = true;

        Promise.all([
            fetchData('vtt_get_provider_voices', providerId),
            fetchData('vtt_get_provider_models', providerId),
        ])
            .then(function (results) {
                var voices = results[0];
                var models = results[1];

                models.forEach(function (model) {
                    var option = document.createElement('option');
                    option.value = model.id;
                    option.textContent = model.label;
                    modelSelect.appendChild(option);
                });

                voices.forEach(function (voice) {
                    var option = document.createElement('option');
                    option.value = voice.id;
                    option.textContent = voice.label;
                    voiceSelect.appendChild(option);
                });

                modelSelect.disabled = false;
                voiceSelect.disabled = false;
            })
            .catch(function (error) {
                console.error('Error fetching provider data:', error);
            })
            .finally(function () {
                modelSpinner.classList.remove('is-active');
                voiceSpinner.classList.remove('is-active');
            });
    });

    function fetchData(action, providerId) {
        var formData = new FormData();
        formData.append('action', action);
        formData.append('provider_id', providerId);
        formData.append('nonce', nonce);

        return fetch(ajaxUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
        })
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (data.success) {
                    return action.indexOf('voices') !== -1 ? data.data.voices : data.data.models;
                }
                return [];
            });
    }
})();
