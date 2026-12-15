@php($locationVersion = config('locations.version', 'v2'))
<input type="hidden" name="location_version" value="{{ $locationVersion }}">
<div class="address-location-fields">
    <div class="mb-3">
        <label for="{{ $prefix }}-province">Tỉnh / Thành phố</label>
        <select id="{{ $prefix }}-province" name="province_code" data-location-select data-province required>
            <option value="">Đang tải tỉnh / thành phố...</option>
        </select>
    </div>
    @if ($locationVersion === 'v1')
        <div class="mb-3">
            <label for="{{ $prefix }}-district">Quận / Huyện</label>
            <select id="{{ $prefix }}-district" name="district_code" data-location-select data-district required disabled>
                <option value="">Chọn tỉnh / thành phố trước</option>
            </select>
        </div>
    @endif
    <div class="mb-3">
        <label for="{{ $prefix }}-ward">Phường / Xã</label>
        <select id="{{ $prefix }}-ward" name="ward_code" data-location-select data-ward required disabled>
            <option value="">Chọn địa phương cấp trên trước</option>
        </select>
    </div>
</div>
<p class="text-danger" data-location-error role="alert"></p>
<button type="button" class="address-form__retry" data-location-retry hidden>Thử tải lại địa phương</button>
