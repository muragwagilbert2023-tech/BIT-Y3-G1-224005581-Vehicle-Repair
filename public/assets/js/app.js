document.addEventListener('DOMContentLoaded', function () {
    var deleteForms = document.querySelectorAll('form[data-confirm]');
    deleteForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    var customerSelect = document.querySelector('[data-customer-select]');
    var vehicleSelect = document.querySelector('[data-vehicle-select]');
    var status = document.querySelector('[data-form-status]');
    var partsRows = document.querySelector('[data-parts-rows]');
    var partTemplate = document.querySelector('[data-part-row-template]');
    var addPartButton = document.querySelector('[data-add-part]');
    var partsStatus = document.querySelector('[data-parts-status]');

    if (partsRows && partTemplate && addPartButton) {
        var nextPartIndex = Number(partsRows.getAttribute('data-next-index')) || 0;
        addPartButton.addEventListener('click', function () {
            if (partsRows.children.length >= 21) {
                if (partsStatus) {
                    partsStatus.textContent = 'A repair job can have at most 20 different parts.';
                }
                return;
            }

            var row = partTemplate.content.cloneNode(true);
            row.querySelectorAll('[name]').forEach(function (field) {
                field.name = field.name.replace('__INDEX__', String(nextPartIndex));
            });
            partsRows.appendChild(row);
            nextPartIndex += 1;
            partsRows.setAttribute('data-next-index', String(nextPartIndex));
            if (partsStatus) {
                partsStatus.textContent = '';
            }
        });

        partsRows.addEventListener('click', function (event) {
            var removeButton = event.target.closest('[data-remove-part]');
            if (removeButton) {
                removeButton.closest('[data-part-row]').remove();
            }
        });
    }

    if (!customerSelect || !vehicleSelect) {
        return;
    }

    customerSelect.addEventListener('change', async function () {
        var customerId = customerSelect.value;
        var selectedValue = vehicleSelect.value;
        vehicleSelect.replaceChildren(new Option('Choose vehicle', ''));

        if (!customerId) {
            return;
        }

        vehicleSelect.disabled = true;
        if (status) {
            status.textContent = 'Loading vehicles…';
        }

        try {
            var endpoint = customerSelect.getAttribute('data-api-url');
            var response = await fetch(endpoint + '&customer_id=' + encodeURIComponent(customerId), {
                headers: { Accept: 'application/json' }
            });
            var result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Vehicles could not be loaded.');
            }

            result.data.forEach(function (vehicle) {
                var option = new Option(vehicle.label, String(vehicle.id));
                option.selected = String(vehicle.id) === selectedValue;
                vehicleSelect.add(option);
            });
            if (status) {
                status.textContent = result.meta.count
                    ? result.meta.count + ' vehicle(s) available.'
                    : 'No vehicles are registered to this customer yet.';
            }
        } catch (error) {
            if (status) {
                status.textContent = error.message || 'Vehicles could not be loaded. Please try again.';
            }
        } finally {
            vehicleSelect.disabled = false;
        }
    });
});
