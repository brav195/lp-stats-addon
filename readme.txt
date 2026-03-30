=== LearnPress Stats Dashboard ===
Contributors:      sinhvien
Tags:              learnpress, lms, statistics, dashboard
Requires at least: 5.8
Tested up to:      6.7
Requires PHP:      7.4
Stable tag:        1.0.0
License:           GPLv2 or later
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Hiển thị bảng thống kê LearnPress (khóa học, học viên, hoàn thành) trong Admin Dashboard và Shortcode.

== Description ==

Plugin add-on cho LearnPress, hiển thị:
* Tổng số khóa học đang xuất bản.
* Tổng số học viên đã đăng ký ít nhất một khóa học.
* Số lượt hoàn thành khóa học (status = completed).

Hai cách hiển thị:
1. **Dashboard Widget** – Trang wp-admin → Dashboard.
2. **Shortcode** – Chèn `[lp_total_stats]` vào bất kỳ trang/bài viết nào.

== Installation ==

1. Upload thư mục `lp-stats-addon` vào `/wp-content/plugins/`.
2. Kích hoạt plugin qua menu **Plugins** trong WordPress.
3. Đảm bảo LearnPress đã được cài đặt và kích hoạt.
4. Vào **Dashboard** để xem widget thống kê.
5. Dùng shortcode `[lp_total_stats]` ở bất kỳ trang nào.

== Changelog ==

= 1.0.0 =
* Phiên bản đầu tiên.
* Dashboard Widget với 3 thống kê chính.
* Shortcode [lp_total_stats] cho Frontend.
