(function () {
    var form = document.querySelector('.lead-form');
    var serviceSelect = document.querySelector('#service');
    var status = document.querySelector('[data-form-status]');

    document.querySelectorAll('[data-service]').forEach(function (link) {
        link.addEventListener('click', function () {
            if (!serviceSelect) {
                return;
            }
            serviceSelect.value = link.getAttribute('data-service') || '';
        });
    });

    if (!form || !status || !window.fetch) {
        return;
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        var submit = form.querySelector('[type="submit"]');
        var formData = new FormData(form);

        clearErrors();
        status.innerHTML = '';
        if (submit) {
            submit.disabled = true;
            submit.textContent = 'Передаем заявку...';
        }

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                });
            })
            .then(function (result) {
                if (!result.ok || !result.data.ok) {
                    showErrors(result.data.errors || { form: 'Проверьте телефон и согласие, затем отправьте заявку ещё раз.' });
                    return;
                }

                status.innerHTML = '<p class="success-message">' + escapeHtml(result.data.message || 'Заявка принята. Мастер свяжется с вами и уточнит симптомы.') + '</p>';
                form.reset();
            })
            .catch(function () {
                showErrors({ form: 'Заявку не удалось отправить. Позвоните по телефону +7 (953) 182-71-60, чтобы записаться напрямую.' });
            })
            .finally(function () {
                if (submit) {
                    submit.disabled = false;
                    submit.textContent = 'Записаться на диагностику';
                }
            });
    });

    function clearErrors() {
        form.querySelectorAll('.field-error').forEach(function (node) {
            node.textContent = '';
        });
        form.querySelectorAll('[aria-invalid="true"]').forEach(function (node) {
            node.removeAttribute('aria-invalid');
        });
    }

    function showErrors(errors) {
        if (errors.form) {
            status.innerHTML = '<p class="error-message">' + escapeHtml(errors.form) + '</p>';
        }

        Object.keys(errors).forEach(function (field) {
            if (field === 'form') {
                return;
            }

            var message = errors[field];
            var errorNode = form.querySelector('[data-error-for="' + field + '"]');
            var fieldNode = form.querySelector('[name="' + field + '"]');
            if (errorNode) {
                errorNode.textContent = message;
            }
            if (fieldNode) {
                fieldNode.setAttribute('aria-invalid', 'true');
            }
        });
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[character];
        });
    }

    initFramerMotion();

    async function initFramerMotion() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        try {
            var motionLib = await import('https://esm.sh/framer-motion@11.18.2?bundle');
            var animate = motionLib.animate;
            var inView = motionLib.inView;
            var stagger = motionLib.stagger;

            if (typeof animate !== 'function') {
                return;
            }

            animate('.site-header', { opacity: [0, 1], y: [-18, 0] }, {
                duration: 0.55,
                ease: [0.22, 1, 0.36, 1]
            });

            var heroElements = document.querySelectorAll('.hero .eyebrow, .hero h1, .hero-lead, .hero-actions, .hero-stats, .hero-media');
            animate(heroElements, { opacity: [0, 1], y: [28, 0] }, {
                delay: stagger ? stagger(0.08) : 0.08,
                duration: 0.72,
                ease: [0.22, 1, 0.36, 1]
            });

            if (typeof inView === 'function') {
                inView('.section-heading, .service-card, .section-cta, .symptom-grid article, .reviews blockquote, .benefit-grid article, .steps li, .gallery-item, .faq-list details, .lead-form, .map-card', function (element) {
                    if (!element || !element.style) {
                        return;
                    }
                    element.style.opacity = '1';
                    animate(element, { y: [22, 0] }, {
                        duration: 0.68,
                        ease: [0.22, 1, 0.36, 1]
                    });
                }, { margin: '0px 0px -12% 0px' });
            }
        } catch (error) {
            return;
        }
    }
})();
