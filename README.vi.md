# Nền tảng Đặt lịch (Booking Platform) — Giải thích bằng tiếng Việt

Tài liệu này giải thích nội dung của `README.md` bằng tiếng Việt. Khi hai file khác nhau,
`README.md` là bản chính (Claude Code đọc và cập nhật bản tiếng Anh).

Đây là hệ thống đặt lịch trực tuyến cho mọi doanh nghiệp "bán thời gian": phòng khám,
salon, spa, sân thể thao, phòng tập, gia sư, tiệm sửa chữa… Mỗi doanh nghiệp có trang đặt lịch
công khai, lịch làm việc cho nhân viên, thanh toán, nhắc lịch và báo cáo.

> **Trạng thái:** đang lên kế hoạch. README mô tả hệ thống mục tiêu. Tiến độ xây dựng nằm trong
> `docs/ROADMAP.md`; mỗi giai đoạn sẽ cập nhật README khi logic hoặc lệnh thay đổi.

---

## 1. Tính năng

### Cho khách hàng
- Đặt lịch 24/7 từ trang công khai của doanh nghiệp hoặc widget nhúng vào website
- Chọn dịch vụ, chi nhánh, nhân viên (hoặc "ai cũng được") và giờ
- Đặt cọc hoặc trả toàn bộ online, hoặc trả tại chỗ
- Quản lý lịch qua đường link riêng: đổi giờ, huỷ, thêm vào lịch điện thoại (.ics)
- Nhận email nhắc lịch; đăng ký danh sách chờ khi hết chỗ
- Đặt lịch lặp lại (ví dụ: thuê sân mỗi thứ Ba lúc 19:00)

### Cho doanh nghiệp
- Nhiều chi nhánh, mỗi chi nhánh có múi giờ và giờ mở cửa riêng
- **Tài nguyên (resource)**: nhân viên, phòng, sân, ghế, máy móc
- **Dịch vụ**: thời lượng, thời gian đệm, giá, tiền cọc, sức chứa, tài nguyên cần dùng
- Giá giờ cao điểm / thấp điểm (ví dụ: sân buổi tối đắt hơn)
- Giờ làm việc, ngày nghỉ lễ, nhân viên nghỉ phép, mở cửa thêm đột xuất
- Quy định đặt lịch: báo trước tối thiểu, đặt trước tối đa bao nhiêu ngày, cần duyệt, phí huỷ muộn, phí không đến
- Lịch nhân viên cập nhật trực tiếp, tạo lịch thủ công, check-in, đánh dấu khách không đến
- Danh sách khách hàng, lịch sử đặt, ghi chú riêng
- Báo cáo: số lượt đặt, doanh thu, tỷ lệ sử dụng, tỷ lệ không đến
- REST API và trợ lý AI đặt lịch (tuỳ chọn)

### Áp dụng cho từng loại hình

| Loại hình | Tài nguyên | Cách cấu hình dịch vụ |
|---|---|---|
| Phòng khám | bác sĩ, phòng điều trị, thiết bị | khám 30 phút cần 1 bác sĩ; điều trị laser cần 1 bác sĩ + phòng laser; có phiếu khai thông tin; có thể yêu cầu duyệt |
| Salon / spa | thợ, ghế, giường | khách chọn thợ hoặc "ai cũng được"; 10 phút dọn dẹp sau mỗi khách |
| Sân thể thao | sân, mặt sân | thuê 60/90/120 phút theo bước 30 phút; giá cao điểm; đặt cố định hàng tuần |
| Phòng tập / studio | huấn luyện viên, phòng | lớp học nhóm có số chỗ (ví dụ 12 chỗ) |
| Khác | bất cứ thứ gì có thể đặt | dùng cùng các khối xây dựng trên |

---

## 2. Công nghệ

| Thành phần | Công nghệ | Dùng để |
|---|---|---|
| Framework | Laravel 13, PHP 8.3+ | ứng dụng chính |
| Giao diện | Livewire starter kit | trang quản trị và trang đặt lịch |
| Cơ sở dữ liệu | PostgreSQL 16+ với `btree_gist` | toàn bộ dữ liệu; ràng buộc loại trừ chống đặt trùng |
| Cache / hàng đợi | Redis, Horizon | cache lịch trống, job, khoá, giới hạn tần suất |
| Thời gian thực | Reverb | lịch nhân viên tự cập nhật |
| Thanh toán | interface `PaymentGateway`, Stripe trước | đặt cọc, hoàn tiền; VNPay/MoMo bổ sung sau |
| Email (local) | Mailpit | xem email khi phát triển |
| Kiểm thử | Pest, Larastan, Pint, k6 | chất lượng code và kiểm thử tải |
| AI (sau) | Laravel AI SDK, Laravel MCP | trợ lý đặt lịch, công cụ cho AI |
| Phát triển | Docker qua Sail, Claude Code + Laravel Boost | môi trường local, lập trình có AI hỗ trợ |

---

## 3. Kiến trúc

```
Khách ──▶ Trang đặt lịch (/b/{slug-doanh-nghiệp})
              │  1. hỏi các khung giờ trống
              ▼
       Bộ tính lịch trống (chỉ đọc, cache trong Redis)
              │  2. giữ chỗ khung giờ đã chọn
              ▼
       Các Action đặt lịch ──▶ PostgreSQL (ràng buộc loại trừ = không thể đặt trùng)
              │  3. thanh toán cọc (nếu có)
              ▼
       Cổng thanh toán ──webhook──▶ xác nhận lịch
              │
              ▼
       Job trong hàng đợi: xác nhận, nhắc lịch, danh sách chờ, cập nhật lịch (Reverb)

Nhân viên ──▶ Trang quản trị (/app): lịch, đơn đặt, khách hàng, dịch vụ, giờ làm, báo cáo
```

Chỉ **một** ứng dụng Laravel, chia thư mục theo nghiệp vụ, **không** dùng microservice.
Lý do: hệ thống đặt lịch cần dữ liệu luôn nhất quán, và một transaction trong một database
là cách đơn giản nhất để đảm bảo điều đó.

---

## 4. Khái niệm chính

| Thuật ngữ | Ý nghĩa |
|---|---|
| **Business** (doanh nghiệp) | một khách thuê nền tảng (tenant). Mọi dữ liệu thuộc về một doanh nghiệp. |
| **Member** (thành viên) | người làm việc cho doanh nghiệp, vai trò `owner` (chủ), `manager` (quản lý), `staff` (nhân viên). |
| **Location** (chi nhánh) | một cơ sở có địa chỉ và múi giờ IANA (ví dụ `Asia/Ho_Chi_Minh`). |
| **Resource** (tài nguyên) | thứ chỉ làm được một việc tại một thời điểm: nhân viên, phòng, sân, máy. |
| **Service** (dịch vụ) | thứ khách đặt. Có thời lượng, thời gian đệm, giá và yêu cầu tài nguyên. Chạy ở một chi nhánh: nơi có các tài nguyên của nó. |
| **Requirement** (yêu cầu) | nhóm tài nguyên thay thế được cho nhau, ví dụ "1 trong: BS A, BS B". |
| **Schedule** (lịch làm việc) | giờ làm hàng tuần của tài nguyên, theo giờ địa phương. |
| **Exception** (ngoại lệ) | thay đổi theo ngày cụ thể: chi nhánh nghỉ lễ hoặc tài nguyên mở thêm giờ. |
| **Time off** (nghỉ phép) | khoảng thời gian một tài nguyên không làm việc. |
| **Booking** (lịch đặt) | việc khách đặt một dịch vụ vào một thời điểm. |
| **Allocation** (phân bổ) | khoảng thời gian một lịch đặt chiếm trên một tài nguyên, đã bao gồm thời gian đệm. |
| **Hold** (giữ chỗ) | lịch tạm thời giữ khung giờ trong lúc khách điền thông tin và thanh toán. |
| **Class session** (buổi học nhóm) | một buổi có lịch cố định và số chỗ ngồi. |

---

## 5. Mô hình dữ liệu (PostgreSQL)

Các bảng chính và ý nghĩa (tên cột giữ nguyên như bản tiếng Anh):

| Bảng | Lưu gì |
|---|---|
| `businesses` | doanh nghiệp: tên, slug, loại hình, múi giờ, tiền tệ, ngôn ngữ, cài đặt (json), `is_active`, `version` |
| `business_user` | thành viên và vai trò |
| `locations` | chi nhánh: tên, địa chỉ, số điện thoại, múi giờ |
| `resources` | tài nguyên: loại (staff, room, court, equipment), tên, liên kết user nếu là nhân viên (mỗi user tối đa một tài nguyên trong một doanh nghiệp), `is_active` |
| `services` | dịch vụ: loại (`appointment` = hẹn riêng, `class` = lớp nhóm), thời lượng, đệm trước/sau, bước khung giờ, giá, cọc, báo trước tối thiểu, đặt trước tối đa, cần duyệt |
| `service_requirements`, `requirement_resource` | dịch vụ cần những nhóm tài nguyên nào, mỗi nhóm cần bao nhiêu |
| `pricing_rules` | giá theo thứ trong tuần và khung giờ (cao điểm) cho dịch vụ, tài nguyên hoặc cả hai, có tiền tệ và độ ưu tiên |
| `schedules` | giờ làm hàng tuần của tài nguyên, mỗi ngày có thể có nhiều khoảng |
| `schedule_exceptions` | ngày nghỉ lễ của chi nhánh (cả ngày) hoặc giờ mở thêm của tài nguyên |
| `time_off` | nghỉ phép của tài nguyên; lý do được mã hoá |
| `customers` | khách hàng theo từng doanh nghiệp; ghi chú được mã hoá |
| `bookings` | lịch đặt: giờ bắt đầu/kết thúc, trạng thái, hạn giữ chỗ, giá, tiền cọc, đã trả, nguồn đặt, mã quản lý (đã băm) |
| `booking_allocations` | khoảng thời gian (`tstzrange`) lịch đặt chiếm trên từng tài nguyên, cờ `is_active` |
| `class_sessions` | buổi học nhóm: giờ, sức chứa, số chỗ đã đặt |
| `booking_series` | chuỗi lịch lặp hàng tuần |
| `payments`, `provider_events` | giao dịch thanh toán; sự kiện webhook từ cổng thanh toán (chống xử lý trùng) |
| `waitlist_entries` | danh sách chờ |
| `intake_forms`, `intake_responses` | phiếu khai thông tin (ví dụ phòng khám); câu trả lời được mã hoá |
| `notification_logs` | nhật ký thông báo đã gửi; khoá duy nhất để không gửi trùng |
| `audit_logs` | ai đã làm gì, với đối tượng nào, khi nào (chỉ lưu id và tên trường, không lưu dữ liệu cá nhân) |

### Chống đặt trùng — dòng quan trọng nhất của cả hệ thống

```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;

ALTER TABLE booking_allocations
  ADD CONSTRAINT no_overlapping_allocations
  EXCLUDE USING gist (resource_id WITH =, period WITH &&)
  WHERE (is_active);
```

Giải thích: PostgreSQL **từ chối** mọi cặp phân bổ đang hoạt động của cùng một tài nguyên có
khoảng thời gian chồng lên nhau, kể cả khi hai khách bấm đặt trong cùng một mili giây.
Khoảng thời gian là nửa mở `[bắt đầu, kết thúc)`, nên lịch 9:00–10:00 và 10:00–11:00
**không** bị coi là trùng.

Vì sao không kiểm tra bằng PHP? Cách "kiểm tra còn trống → rồi mới lưu" có kẽ hở: hai request
cùng kiểm tra thấy trống, rồi cả hai cùng lưu. Để database quyết định thì không có kẽ hở này.

---

## 6. Logic nghiệp vụ

### 6.1 Tính khung giờ trống
Đầu vào: dịch vụ, chi nhánh, khoảng ngày (giờ địa phương), tài nguyên khách chọn (nếu có).

1. Đổi mỗi ngày địa phương thành khoảng giờ UTC theo múi giờ chi nhánh.
2. Với mỗi tài nguyên phù hợp, tính **khoảng trống**:
   giờ làm hàng tuần của ngày đó
   \+ ngoại lệ mở thêm
   − ngoại lệ đóng cửa của chi nhánh
   − nghỉ phép
   − các phân bổ đang hoạt động (đã gồm thời gian đệm).
3. Sinh các giờ bắt đầu ứng viên theo **giờ địa phương**, cách nhau `slot_interval_minutes` tính từ giờ mở cửa,
   để khung giờ tròn kiểu 9:00, 9:30…
4. Một giờ bắt đầu hợp lệ khi mọi nhóm yêu cầu đều có đủ `quantity` tài nguyên rảnh trong khoảng
   `[bắt đầu − đệm trước, bắt đầu + thời lượng + đệm sau)`.
5. Bỏ các giờ sớm hơn `bây giờ + thời gian báo trước` hoặc xa hơn `bây giờ + số ngày đặt trước tối đa`.
6. Gắn giá theo quy tắc giá (quy tắc khớp có ưu tiên cao nhất, nếu không có thì dùng giá dịch vụ).

Với lớp học nhóm: khung trống chính là danh sách buổi học còn chỗ (`seats_taken < capacity`).

Bộ tính toán là **PHP thuần** trong `app/Domain/Availability`, không truy vấn database
(dữ liệu được nạp trước), nên chạy nhanh và dễ test. Kết quả được cache trong Redis theo dịch vụ,
chi nhánh, ngày, kèm `version` của doanh nghiệp trong khoá cache. Mọi thay đổi về giờ làm, ngày lễ,
nghỉ phép, tài nguyên, dịch vụ, quy tắc giá, chi nhánh, quy định đặt lịch hay lịch đặt đều tăng `version`
ngay sau khi thay đổi được lưu, nên cache cũ tự hết hiệu lực. Cache chỉ dùng để **hiển thị**;
bước đặt lịch luôn kiểm tra lại trong database.

**Nhập lịch làm việc** (chủ và quản lý, mọi giờ theo múi giờ của chi nhánh):
- **Giờ làm hàng tuần** của tài nguyên: mỗi ngày có thể có nhiều khoảng, không được chồng nhau. Kết thúc 00:00
  nghĩa là nửa đêm; ca đêm thì nhập ở cả hai ngày. Nút "Copy Monday" chép giờ thứ Hai sang thứ Ba đến thứ Sáu.
  Bảng đã có `effective_from` và `effective_until`, nhưng trang chỉnh sửa chưa cho nhập ngày.
- **Ngày lễ** đóng cửa cả chi nhánh trọn ngày, và được ưu tiên hơn giờ mở thêm.
- **Giờ mở thêm** thêm giờ làm cho một tài nguyên trong một ngày.
- **Nghỉ phép** chặn một tài nguyên, lưu theo UTC. Giờ không tồn tại do chỉnh đồng hồ bị từ chối; giờ lặp lại
  hai lần thì được tính cả hai.

### 6.2 Vòng đời một lịch đặt

```
              ┌──────────▶ expired            (hết hạn giữ chỗ)
              │
 held ────────┼──────────▶ pending_approval ──▶ confirmed
 (giữ chỗ)    │            (chờ duyệt)           (đã xác nhận)
              └──────────▶ confirmed ─────────────┼──▶ checked_in ──▶ completed
                                                  │    (đã đến)        (hoàn tất)
                                                  ├──▶ cancelled (đã huỷ)
                                                  └──▶ no_show   (không đến)
```

1. **Giữ chỗ:** khách chọn giờ. Trong **một transaction**: vô hiệu các lần giữ chỗ đã hết hạn trên
   cùng tài nguyên, chọn tài nguyên, tạo lịch đặt trạng thái `held` (hết hạn sau 10 phút) cùng các phân bổ.
   Nếu PostgreSQL báo lỗi vi phạm ràng buộc loại trừ (mã `23P01`), khách thấy thông báo
   "giờ này vừa có người đặt" và danh sách giờ trống mới.
2. **Điền thông tin và thanh toán:** khách nhập liên hệ, trả cọc nếu cần. Thời hạn giữ chỗ được
   kéo dài theo phiên thanh toán (tối đa 30 phút).
3. **Xác nhận:** không cần thanh toán thì xác nhận ngay. Có thanh toán thì chỉ xác nhận khi nhận được
   **webhook thanh toán đã xác minh**. Dịch vụ cần duyệt chuyển sang `pending_approval` để nhân viên duyệt.
4. **Hết hạn:** lệnh `bookings:expire-holds` chạy mỗi phút, chuyển các lần giữ chỗ quá hạn sang `expired`
   và giải phóng khung giờ.
5. **Đổi giờ:** trong một transaction, tạo phân bổ mới và vô hiệu phân bổ cũ. Nếu giờ mới bị trùng,
   giữ nguyên lịch cũ.
6. **Huỷ:** giải phóng khung giờ, áp dụng chính sách huỷ (hoàn tiền hoặc tính phí), mời người trong danh sách chờ.
7. **Sau buổi hẹn:** nhân viên check-in; `bookings:complete-past` đánh dấu hoàn tất; khách không đến được
   nhân viên đánh dấu, hoặc tự động sau thời gian chờ nếu doanh nghiệp bật tính năng này.

**Chọn tài nguyên khi khách chọn "ai cũng được":** lấy tài nguyên rảnh có ít phút đã đặt nhất trong ngày,
nếu bằng nhau thì theo tên. Cách này chia đều công việc và cho kết quả ổn định khi test.

### 6.3 Quy định đặt lịch của doanh nghiệp (`BookingPolicy`)

| Cài đặt | Ví dụ | Ý nghĩa |
|---|---|---|
| `hold_minutes` | 10 | giữ chỗ bao lâu khi khách đang đặt |
| `min_notice_minutes` | 120 | phải đặt trước ít nhất 2 giờ (dịch vụ có thể ghi đè) |
| `max_advance_days` | 60 | đặt trước tối đa 60 ngày (dịch vụ có thể ghi đè) |
| `cancel_free_until_hours` | 24 | huỷ miễn phí nếu trước giờ hẹn 24 giờ |
| `late_cancel_fee` | 50 % hoặc giữ tiền cọc | phí huỷ muộn |
| `reschedule_until_hours` | 12 | được đổi giờ đến trước 12 giờ |
| `no_show_fee` / `auto_no_show_after_minutes` | giữ cọc / 30 | phí không đến / tự đánh dấu sau 30 phút |
| `reminder_minutes` | `[1440, 120]` | nhắc trước 24 giờ và 2 giờ |
| `customer_fields` | phone, email | thông tin khách bắt buộc |

Các cài đặt nằm trong `businesses.settings` và được đọc qua `App\Domain\Policies\BookingPolicy`;
giá trị thiếu hoặc không hợp lệ sẽ dùng mặc định trong `config/booking.php`. Chủ và quản lý chỉnh sửa
ở trang **Booking rules**. Đã làm xong: giữ chỗ, báo trước tối thiểu, đặt trước tối đa, huỷ miễn phí,
hạn đổi giờ và nhắc lịch. Phí, xử lý khách không đến và `customer_fields` sẽ có ở các giai đoạn dùng đến chúng.

### 6.4 Dịch vụ và giá
- Dịch vụ cần ít nhất một yêu cầu tài nguyên. Mỗi yêu cầu phải có đủ tài nguyên đang hoạt động theo số
  lượng (dịch vụ đã tắt được phép giữ tài nguyên không hoạt động), một tài nguyên chỉ nằm trong một yêu cầu của dịch vụ, và tất cả phải ở **cùng một chi nhánh**.
  Doanh nghiệp có nhiều chi nhánh tạo dịch vụ riêng cho từng chi nhánh.
- Tài nguyên và dịch vụ được tắt đi chứ không xoá, vì các lịch đặt cũ còn tham chiếu đến chúng.
- Giá gốc nằm trên dịch vụ, lưu bằng **số nguyên** theo đơn vị nhỏ nhất của tiền tệ
  (VND không có số lẻ, USD có 2 số lẻ). Không bao giờ dùng số thực (float) cho tiền.
- Quy tắc giá ghi đè theo thứ và khung giờ, cho dịch vụ hoặc tài nguyên (ví dụ sân sau 17:00 ngày thường đắt hơn).
  Quy tắc có `priority` cao nhất được áp dụng; nếu bằng nhau thì dùng quy tắc tạo trước.
- Giờ bắt đầu (giờ địa phương) của lịch đặt quyết định giá. Khung giờ tính cả lúc bắt đầu nhưng không
  tính lúc kết thúc; kết thúc 00:00 nghĩa là hết ngày.
- Quy tắc chỉ gắn với tài nguyên áp dụng cùng một giá cho mọi dịch vụ dùng tài nguyên đó, dù thời lượng khác nhau.
- Quy tắc gắn với cả dịch vụ và tài nguyên chỉ được chấp nhận khi dịch vụ dùng tài nguyên đó.
- Giá được **chốt vào lịch đặt** lúc giữ chỗ, nên đổi bảng giá sau đó không ảnh hưởng lịch đã đặt.
- Tiền cọc = số tiền cố định hoặc phần trăm giá.

Chủ và quản lý chỉnh sửa ở trang **Pricing rules**. `App\Domain\Pricing\PriceCalculator` áp dụng các quy tắc.

### 6.5 Thanh toán
- Mọi cổng thanh toán nằm sau interface `PaymentGateway`: tạo phiên thanh toán, hoàn tiền,
  xác minh webhook, đọc sự kiện.
- Stripe là cổng đầu tiên; VNPay và MoMo có thể thêm sau mà không phải sửa logic đặt lịch.
- Webhook được xác minh chữ ký, lưu vào `provider_events` (mỗi sự kiện chỉ lưu một lần, nên gửi trùng bị bỏ qua),
  rồi xử lý trong job hàng đợi.
- Lịch đặt chỉ được coi là đã trả tiền khi có **webhook đã xác minh**, không phải khi khách được chuyển
  về trang "thanh toán thành công". Nếu khách trả tiền muộn cho lần giữ chỗ đã hết hạn và giờ đó đã có người khác đặt,
  hệ thống tự hoàn tiền.

### 6.6 Thông báo
- Xác nhận, đổi giờ, huỷ, nhắc lịch, mời từ danh sách chờ, báo nhân viên khi có lịch mới.
- Gửi email trước, kèm file `.ics`; SMS hoặc Zalo có thể thêm sau qua interface kênh gửi.
- `bookings:send-reminders` chạy mỗi 5 phút. `notification_logs` có khoá duy nhất, nên một lời nhắc
  không bao giờ bị gửi hai lần, kể cả khi lệnh chạy chồng nhau.
- Giờ trong tin nhắn dùng **múi giờ của chi nhánh** và ngôn ngữ của doanh nghiệp.

### 6.7 Lớp nhóm, lịch lặp lại và danh sách chờ
- **Lớp nhóm:** khi đặt chỗ, khoá dòng buổi học (`SELECT ... FOR UPDATE`), kiểm tra còn chỗ,
  rồi tăng số chỗ đã đặt trong cùng transaction.
- **Lịch lặp lại:** mỗi lần trong chuỗi là một lịch đặt riêng. Các lần bị trùng được liệt kê cho khách
  chọn chấp nhận hoặc đổi giờ; không bao giờ bị bỏ qua âm thầm.
- **Danh sách chờ:** khi có khung giờ phù hợp được giải phóng, người đầu tiên nhận lời mời có hạn
  (ví dụ 15 phút); hết hạn thì mời người tiếp theo.

---

## 7. Cài đặt và chạy dự án

Cần có: Docker Desktop (hoặc Docker Engine) và Git. PHP và Composer trên máy chỉ cần cho lần
`composer install` đầu tiên. Ứng dụng chạy ở cổng 8989 (`APP_PORT` trong `.env`).

```bash
git clone <địa-chỉ-repo> booking-platform
cd booking-platform
cp .env.example .env

composer install
./vendor/bin/sail up -d                          # khởi động các container
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed         # tạo bảng + dữ liệu mẫu: phòng khám, salon, sân thể thao
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

Mở thêm các terminal khác:

```bash
./vendor/bin/sail artisan horizon                # chạy worker hàng đợi
./vendor/bin/sail artisan schedule:work          # chạy các lệnh định kỳ
./vendor/bin/sail artisan reverb:start           # lịch cập nhật trực tiếp
```

| Địa chỉ | Là gì |
|---|---|
| http://localhost:8989 | ứng dụng (đăng nhập bằng tài khoản chủ mẫu mà seeder in ra) |
| http://localhost:8989/onboarding | tạo doanh nghiệp; người dùng mới chưa có doanh nghiệp sẽ được đưa đến đây |
| http://localhost:8989/b/demo-clinic | trang đặt lịch công khai |
| http://localhost:8989/horizon | bảng theo dõi hàng đợi |
| http://localhost:8025 | Mailpit (xem email) |

Mẹo: thêm `alias sail='./vendor/bin/sail'` vào file cấu hình shell để gõ ngắn hơn.

### Các lệnh hay dùng

| Lệnh | Tác dụng |
|---|---|
| `sail artisan migrate:fresh --seed` | xoá và tạo lại database với dữ liệu mẫu |
| `sail test` | chạy toàn bộ test |
| `sail test --filter=Availability` | chạy một nhóm test |
| `sail composer pint` | tự sửa định dạng code |
| `sail composer phpstan` | phân tích tĩnh, tìm lỗi kiểu dữ liệu |
| `sail artisan boost:install` | cài Laravel Boost cho Claude Code |
| `k6 run tests/load/booking-race.js` | test tải: nhiều người cùng đặt một giờ (giai đoạn 13) |

### Các lệnh chạy định kỳ (khai báo trong `routes/console.php`)

| Lệnh | Tần suất | Làm gì |
|---|---|---|
| `bookings:expire-holds` | 1 phút | huỷ giữ chỗ quá hạn, giải phóng khung giờ |
| `bookings:send-reminders` | 5 phút | gửi lời nhắc đến hạn, mỗi lời nhắc một lần |
| `bookings:complete-past` | 15 phút | đánh dấu lịch đã xong là hoàn tất |
| `bookings:mark-no-shows` | 15 phút | tự đánh dấu không đến (nếu doanh nghiệp bật) |
| `waitlist:expire-offers` | 1 phút | chuyển lời mời quá hạn cho người tiếp theo |
| `payments:reconcile` | mỗi giờ | đối soát thanh toán đang chờ với cổng thanh toán |

---

## 8. Chiến lược kiểm thử
- **Unit test** cho logic thuần: tính lịch trống, giá, chính sách huỷ, đổi múi giờ.
  Có cả trường hợp đổi giờ mùa hè/đông (DST), ví dụ `America/New_York` vào tháng 3 và tháng 11,
  dù Việt Nam không có DST, vì nền tảng có thể phục vụ doanh nghiệp ở nước khác.
- **Feature test** cho mọi action và endpoint, kèm test chứng minh doanh nghiệp này không truy cập được
  dữ liệu của doanh nghiệp khác.
- **Test đồng thời** trên PostgreSQL thật: hai transaction cùng đặt một khung giờ → chỉ một thành công.
- **Test tải** bằng k6: nhiều người cùng đặt một khung giờ "hot" → đúng một lịch đặt, các lỗi còn lại
  đều là "giờ đã có người đặt".

---

## 9. Cấu trúc thư mục

```
app/
  Actions/            mỗi class một nghiệp vụ: đặt lịch, tính lịch trống, thanh toán, khách hàng...
  Domain/             logic thuần, không dùng database: lịch trống, giá, chính sách
  Enums/              BookingStatus, ResourceType, ServiceKind...
  Http/Controllers/   controller mỏng, webhook, API
  Livewire/           component Admin/ (quản trị) và Public/ (khách)
  Models/             Eloquent model (có trait BelongsToBusiness)
  Payments/           interface PaymentGateway và các adapter
  Policies/           phân quyền
config/booking.php    giá trị mặc định của nền tảng
docs/ROADMAP.md       kế hoạch xây dựng
.claude/skills/       các skill cho Claude Code
tests/Unit, tests/Feature, tests/load
```

---

## 10. Làm việc với Claude Code
- `CLAUDE.md`: quy tắc Claude Code đọc mỗi phiên làm việc (cách làm việc, nguyên tắc hành vi, quy tắc bắt buộc).
- `docs/ROADMAP.md`: kế hoạch, mỗi phiên làm **một** giai đoạn, có ô đánh dấu tiến độ.
- `.claude/skills/`: hướng dẫn chi tiết cho các phần khó. Claude Code tự nạp skill khi công việc phù hợp,
  và bạn có thể gọi trực tiếp:
  - `/start-phase 3` bắt đầu giai đoạn 3 ở chế độ lập kế hoạch (chờ bạn duyệt rồi mới code)
  - `/phase-review 3` rà soát kỹ giai đoạn 3 sau khi làm xong

| Skill | Nội dung |
|---|---|
| `availability-engine` | cách tính khung giờ trống, cache, test |
| `booking-concurrency` | giữ chỗ, ràng buộc loại trừ, khoá dòng, test tranh chấp |
| `tenant-isolation` | tách dữ liệu giữa các doanh nghiệp, phân quyền, test |
| `timezones` | lưu UTC, lịch theo giờ địa phương, DST |
| `payments` | interface cổng thanh toán, webhook, hoàn tiền |
| `laravel-feature` | quy trình thêm một tính năng từ đầu đến cuối |
| `start-phase` | quy trình bắt đầu một giai đoạn |
| `phase-review` | danh sách kiểm tra sau mỗi giai đoạn |

---

## 11. Bảo mật và quyền riêng tư
- Dữ liệu mỗi doanh nghiệp được tách bằng global scope và policy, có test cho từng loại dữ liệu.
- Các endpoint công khai (xem giờ trống, giữ chỗ, đặt lịch) bị giới hạn tần suất theo IP và theo doanh nghiệp.
- Link quản lý lịch dùng mã ngẫu nhiên dài, database chỉ lưu bản băm (hash).
- Ghi chú khách hàng và câu trả lời phiếu khai được mã hoá; không ghi thông tin cá nhân vào log.
- Webhook thanh toán được xác minh và chống xử lý trùng. Ứng dụng không bao giờ chạm vào dữ liệu thẻ.
- Dữ liệu sức khoẻ (phòng khám) cần cẩn thận: chỉ thu thập những gì cần thiết, và tuân thủ luật bảo vệ
  dữ liệu cá nhân của nước nơi doanh nghiệp hoạt động.
- Doanh nghiệp có thể xuất và xoá dữ liệu của một khách hàng.

---

## 12. Triển khai (giai đoạn 13)
Image Docker cho production (build nhiều bước, chạy bằng user không phải root, bật OPcache) và
`docker-compose.prod.yml` gồm: app, Horizon, scheduler, Reverb, PostgreSQL, Redis. Kiểm tra sức khoẻ tại `/up`,
giám sát bằng Laravel Pulse, sao lưu database hằng ngày, và dùng chính **Uptime monitor** bạn đã làm
để theo dõi các trang công khai.

---

## Lộ trình tóm tắt

| # | Giai đoạn | Kết quả |
|---|---|---|
| 0 | Khởi tạo dự án | công cụ, CI, Sail |
| 1 | Doanh nghiệp và tách dữ liệu | doanh nghiệp, thành viên, vai trò, chi nhánh |
| 2 | Danh mục | tài nguyên, dịch vụ, yêu cầu, quy tắc giá |
| 3 | Lịch làm việc | giờ làm, ngoại lệ, nghỉ phép |
| 4 | Bộ tính lịch trống | khung giờ trống chính xác, có cache |
| 5 | Lõi đặt lịch | giữ chỗ, xác nhận, huỷ, đổi giờ, không đặt trùng |
| 6 | Trang đặt lịch công khai | khách đặt được online |
| 7 | Thanh toán | đặt cọc, hoàn tiền, webhook |
| 8 | Thông báo | xác nhận, nhắc lịch, .ics |
| 9 | Lịch nhân viên | lịch trực tiếp, tạo lịch thủ công, check-in |
| 10 | Tính năng theo ngành | lớp nhóm, lịch lặp, danh sách chờ, phiếu khai |
| 11 | Báo cáo và API | thống kê, REST API |
| 12 | Trợ lý AI | chat đặt lịch, công cụ MCP |
| 13 | Production | test tải, Docker, giám sát |

Chi tiết từng giai đoạn: xem `docs/ROADMAP.md`.
