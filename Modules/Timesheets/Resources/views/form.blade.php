<section class="card" aria-labelledby="entry-heading">
    <div class="card-heading">
        <p class="section-kicker">Nhập liệu</p>
        <h2 id="entry-heading">Ghi giờ thủ công</h2>
        <p class="muted">Thêm một dòng giờ cho ngày đang chọn.</p>
    </div>
    @if($assignments->isEmpty())
        <p class="empty-note">Chưa có công việc được phân công cho ngày này. Chọn ngày khác hoặc liên hệ quản lý dự án.</p>
    @else
        <form class="entry" method="post" action="{{ route('modules.timesheets.entries.store') }}">
            @csrf
            <input type="hidden" name="request_id" value="{{ $requestId }}">
            <input type="hidden" name="day" value="{{ $day }}">
            <label>Dự án và công việc
                <select name="assignment" required>
                    <option value="">Chọn công việc</option>
                    @foreach($assignments as $item)
                        @php($key = $item->id.':'.$item->version)
                        <option value="{{ $key }}" @selected(old('assignment') === $key)>{{ $item->project_name }} / {{ $item->task_name }}</option>
                    @endforeach
                </select>
            </label>
            <div class="hours">
                <label>Bắt đầu<input id="start-time" type="time" name="start" required value="{{ old('start') }}"></label>
                <label>Kết thúc<input id="end-time" type="time" name="end" required value="{{ old('end') }}"></label>
            </div>
            <p class="field-hint">Giờ kết thúc sớm hơn được tính sang hôm sau. Tối đa 12 giờ theo ngày bắt đầu.</p>
            <output class="duration-preview" for="start-time end-time" aria-live="polite" hidden></output>
            <label>Mô tả công việc<textarea name="description" rows="3" required maxlength="500" placeholder="Bạn đã làm gì trong khoảng giờ này?">{{ old('description') }}</textarea></label>
            <label>Loại giờ
                <select name="billable" required>
                    <option value="">Chọn loại giờ</option>
                    <option value="1" @selected(old('billable') === '1')>Có thể tính phí</option>
                    <option value="0" @selected(old('billable') === '0')>Nội bộ</option>
                </select>
            </label>
            <button class="primary">Lưu nháp</button>
        </form>
    @endif
</section>
