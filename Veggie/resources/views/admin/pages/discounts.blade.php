@extends('layouts.admin')

@section('title', 'Mã giảm giá')

@section('content')
<div class="right_col" role="main">
    <div class="page-title"><div class="title_left"><h3>Mã giảm giá</h3></div></div>
    <div class="clearfix"></div>
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <div class="row">
        <div class="col-md-4">
            <div class="x_panel"><div class="x_title"><h2>Phát hành mã</h2><div class="clearfix"></div></div>
                <div class="x_content">
                    <form method="POST" action="{{ route('admin.discounts.store') }}">
                        @csrf
                        <div class="form-group"><label for="code">Mã giảm giá</label><input class="form-control" id="code" name="code" value="{{ old('code') }}" maxlength="50" required placeholder=""></div>
                        <div class="form-group"><label for="type">Hình thức giảm</label><select class="form-control" id="type" name="type"><option value="fixed" @selected(old('type') === 'fixed')>Số tiền (đ)</option><option value="percent" @selected(old('type') === 'percent')>Phần trăm (%)</option></select></div>
                        <div class="form-group"><label for="value">Giá trị giảm</label><input class="form-control" id="value" name="value" type="number" min="0.01" step="0.01" value="{{ old('value') }}" required></div>
                        <div class="form-group"><label for="usage_limit">Tổng lượt sử dụng</label><input class="form-control" id="usage_limit" name="usage_limit" type="number" min="1" value="{{ old('usage_limit') }}" required></div>
                        <div class="form-group"><label for="starts_at">Bắt đầu</label><input class="form-control" id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at') }}" required></div>
                        <div class="form-group"><label for="ends_at">Kết thúc</label><input class="form-control" id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at') }}" required></div>
                        <p class="text-muted">Thời gian áp dụng theo giờ Việt Nam (UTC+7).</p>
                        <button type="submit" class="btn btn-success">Phát hành mã</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-8"><div class="x_panel"><div class="x_title"><h2>Danh sách mã</h2><div class="clearfix"></div></div>
            <div class="x_content table-responsive" data-admin-live-region="discounts"><table class="table table-striped">
                <thead><tr><th>Mã</th><th>Mức giảm</th><th>Đã dùng</th><th>Thời hạn</th><th>Người phát hành</th><th>Trạng thái</th><th></th></tr></thead>
                <tbody>@forelse($discounts as $discount)
                    <tr><td><strong>{{ $discount->code }}</strong></td><td>{{ rtrim(rtrim(number_format((float) $discount->value, 2, ',', '.'), '0'), ',') }}{{ $discount->type === 'percent' ? '%' : ' đ' }}</td><td>{{ $discount->used_count }}/{{ $discount->usage_limit }}</td><td>{{ $discount->starts_at->format('d/m/Y H:i') }}<br>đến {{ $discount->ends_at->format('d/m/Y H:i') }}</td><td>{{ $discount->creator?->name ?? '—' }}</td><td>{{ ['inactive' => 'Đã ngừng', 'expired' => 'Hết hạn', 'exhausted' => 'Hết lượt', 'upcoming' => 'Sắp diễn ra', 'active' => 'Đang hoạt động'][$discount->availabilityStatus()] }}</td><td>@if($discount->active)<form method="POST" action="{{ route('admin.discounts.deactivate', $discount) }}">@csrf<button class="btn btn-default btn-sm" type="submit">Ngừng</button></form>@endif</td></tr>
                @empty<tr><td colspan="7">Chưa có mã giảm giá.</td></tr>@endforelse</tbody>
            </table>{{ $discounts->links() }}</div></div></div>
    </div>
</div>
@endsection
