(() => {
    document.querySelectorAll('[data-address-form]').forEach(form => {
        const province = form.querySelector('[data-province]');
        const district = form.querySelector('[data-district]');
        const ward = form.querySelector('[data-ward]');
        const version = form.elements.location_version.value;
        const locationError = form.querySelector('[data-location-error]');
        const addressError = form.querySelector('[data-address-error]');
        const retry = form.querySelector('[data-location-retry]');
        const submit = form.querySelector('[type="submit"]');
        const originalLabel = submit.textContent;
        const originalAction = form.action;
        const title = document.querySelector('[data-address-title]');
        const legacy = form.querySelector('[data-address-legacy]');
        let requestSequence = 0;
        let editSequence = 0;

        function setOptions(select, items, placeholder) {
            select.replaceChildren(new Option(placeholder, ''));
            items.forEach(item => select.add(new Option(item.name, item.code)));
        }

        function resetSelect(select, placeholder) {
            if (!select) return;
            setOptions(select, [], placeholder);
            select.disabled = true;
        }

        async function loadLocations(path, select, placeholder) {
            const sequence = ++requestSequence;
            select.disabled = true;
            setOptions(select, [], 'Đang tải...');
            locationError.textContent = '';
            retry.hidden = true;
            try {
                const response = await fetch(`${path}?version=${encodeURIComponent(version)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!response.ok) throw new Error();
                const result = await response.json();
                if (sequence !== requestSequence) return;
                if (!Array.isArray(result.data)) throw new Error();
                setOptions(select, result.data, placeholder);
                select.disabled = false;
            } catch {
                if (sequence !== requestSequence) return;
                resetSelect(select, 'Không tải được danh sách');
                locationError.textContent = 'Không tải được địa phương. Vui lòng thử lại.';
                retry.hidden = false;
            }
        }

        function loadProvinces() {
            resetSelect(district, 'Chọn tỉnh / thành phố trước');
            resetSelect(ward, 'Chọn địa phương cấp trên trước');
            return loadLocations('/locations/provinces', province, 'Chọn tỉnh / thành phố');
        }

        function loadAfterProvince() {
            resetSelect(district, 'Chọn tỉnh / thành phố trước');
            resetSelect(ward, 'Chọn địa phương cấp trên trước');
            if (!province.value) {
                ++requestSequence;
                return;
            }
            const code = encodeURIComponent(province.value);
            if (district) {
                return loadLocations(`/locations/provinces/${code}/districts`, district, 'Chọn quận / huyện');
            }
            return loadLocations(`/locations/provinces/${code}/wards`, ward, 'Chọn phường / xã');
        }

        function loadAfterDistrict() {
            resetSelect(ward, 'Chọn quận / huyện trước');
            if (!district.value) {
                ++requestSequence;
                return;
            }
            return loadLocations(`/locations/districts/${encodeURIComponent(district.value)}/wards`, ward, 'Chọn phường / xã');
        }

        province.addEventListener('change', loadAfterProvince);
        district?.addEventListener('change', loadAfterDistrict);
        retry.addEventListener('click', () => {
            if (!province.value) return loadProvinces();
            if (district?.value) return loadAfterDistrict();
            return loadAfterProvince();
        });

        form.addEventListener('submit', async event => {
            event.preventDefault();
            addressError.textContent = '';
            if (!province.value || !ward.value || (district && !district.value)) {
                addressError.textContent = 'Vui lòng chọn đầy đủ địa phương trước khi lưu.';
                return;
            }
            if (!form.reportValidity()) return;

            submit.disabled = true;
            submit.textContent = 'Đang lưu...';
            try {
                const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
                    body: new FormData(form),
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    const firstError = Object.values(result.errors || {}).flat()[0];
                    throw new Error(firstError || result.message || 'Không thể lưu địa chỉ.');
                }
                if (form.id === 'new-checkout-address' && result.address) {
                    window.dispatchEvent(new CustomEvent('checkout:address-added', { detail: result.address }));
                    form.reset();
                    form.hidden = true;
                    submit.disabled = false;
                    submit.textContent = originalLabel;
                    loadProvinces();
                } else {
                    window.location.assign(result.redirect_url || window.location.href);
                }
            } catch (error) {
                addressError.textContent = error.message || 'Không thể lưu địa chỉ. Vui lòng thử lại.';
                submit.disabled = false;
                submit.textContent = originalLabel;
            }
        });

        document.getElementById('show-checkout-address')?.addEventListener('click', event => {
            event.preventDefault();
            form.hidden = false;
        });
        document.getElementById('cancel-checkout-address')?.addEventListener('click', () => {
            form.hidden = true;
        });

        if (form.id === 'addAddressForm') {
            document.querySelector('[data-address-add]')?.addEventListener('click', () => {
                ++editSequence;
                form.reset();
                form.action = originalAction;
                form.querySelector('[data-address-method]').value = 'POST';
                form.querySelector('[data-address-id]').value = '';
                form.querySelector('[data-address-default]').hidden = false;
                title.textContent = 'Thêm địa chỉ mới';
                legacy.textContent = '';
                addressError.textContent = '';
                loadProvinces();
            });

            document.querySelectorAll('[data-address-edit]').forEach(button => {
                button.addEventListener('click', async () => {
                    const sequence = ++editSequence;
                    form.reset();
                    form.action = button.dataset.url;
                    form.querySelector('[data-address-method]').value = 'PUT';
                    form.querySelector('[data-address-id]').value = button.dataset.id;
                    form.querySelector('[data-address-default]').hidden = true;
                    form.elements.full_name.value = button.dataset.name;
                    form.elements.phone.value = button.dataset.phone;
                    form.elements.address.value = button.dataset.street;
                    form.querySelector('#default').checked = button.dataset.default === '1';
                    title.textContent = 'Sửa địa chỉ';
                    legacy.textContent = button.dataset.legacy
                        ? `Địa chỉ trước đây: ${button.dataset.legacy}. Vui lòng xác nhận địa phương và nhập số nhà, tên đường.`
                        : '';
                    addressError.textContent = '';
                    await loadProvinces();
                    if (sequence !== editSequence || button.dataset.version !== version) return;
                    province.value = button.dataset.province;
                    if (!province.value) return;
                    await loadAfterProvince();
                    if (sequence !== editSequence || province.value !== button.dataset.province) return;
                    if (district) {
                        district.value = button.dataset.district;
                        if (!district.value) return;
                        await loadAfterDistrict();
                        if (sequence !== editSequence || district.value !== button.dataset.district) return;
                    }
                    ward.value = button.dataset.ward;
                });
            });
        }

        loadProvinces();
        if (form.id === 'addAddressForm') {
            const editId = new URLSearchParams(window.location.search).get('edit_address_id');
            if (editId) {
                const editButton = Array.from(document.querySelectorAll('[data-address-edit]'))
                    .find(button => button.dataset.id === editId);
                editButton?.click();
            }
        }
    });
})();
