<?php
/**
 * Plugin Name:       LearnPress Stats Dashboard
 * Plugin URI:        https://github.com/yourrepo/lp-stats-addon
 * Description:       Hiển thị bảng thống kê LearnPress dưới dạng Dashboard Widget và Shortcode [lp_total_stats].
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Sinh Vien
 * Author URI:        https://example.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lp-stats-addon
 * Domain Path:       /languages
 */

// Bảo vệ file khỏi truy cập trực tiếp
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Định nghĩa các hằng số plugin
define( 'LP_STATS_ADDON_VERSION', '1.0.0' );
define( 'LP_STATS_ADDON_DIR', plugin_dir_path( __FILE__ ) );
define( 'LP_STATS_ADDON_URL', plugin_dir_url( __FILE__ ) );

/**
 * Class chính của plugin
 */
class LP_Stats_Addon {

    /**
     * Khởi tạo singleton instance
     *
     * @var LP_Stats_Addon
     */
    private static $instance = null;

    /**
     * Lấy instance duy nhất của class (Singleton Pattern)
     *
     * @return LP_Stats_Addon
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor – đăng ký tất cả hooks
     */
    private function __construct() {
        // Enqueue styles cho admin widget
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );

        // Đăng ký Dashboard Widget cho trang Admin
        add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );

        // Đăng ký Shortcode cho Frontend
        add_shortcode( 'lp_total_stats', array( $this, 'render_shortcode' ) );

        // Enqueue styles cho frontend shortcode
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_styles' ) );
    }

    // =========================================================
    // PHẦN 1: TRUY VẤN DỮ LIỆU
    // =========================================================

    /**
     * Lấy tổng số khóa học hiện có.
     *
     * Sử dụng WP_Query để đếm các post có post_type = 'lp_course'
     * và post_status = 'publish'. Đây là cách an toàn, tận dụng
     * WordPress cache layer.
     *
     * @return int Tổng số khóa học.
     */
    public function get_total_courses() {
        $query = new WP_Query( array(
            'post_type'      => 'lp_course',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids', // Chỉ lấy ID để tối ưu bộ nhớ
        ) );
        return (int) $query->found_posts;
    }

    /**
     * Lấy tổng số học viên đã đăng ký (ít nhất 1 khóa học).
     *
     * Truy vấn bảng learnpress_user_items trong database để đếm
     * số user_id phân biệt có item_type = 'lp_course'.
     * Đây là cách chính xác nhất vì nó đọc trực tiếp từ bảng
     * ghi nhận quan hệ học viên – khóa học của LearnPress.
     *
     * @return int Tổng số học viên đã đăng ký.
     */
    public function get_total_enrolled_students() {
        global $wpdb;

        // Tên bảng đầy đủ có prefix (ví dụ: wp_learnpress_user_items)
        $table = $wpdb->prefix . 'learnpress_user_items';

        // Kiểm tra bảng tồn tại trước khi truy vấn
        $table_exists = $wpdb->get_var(
            $wpdb->prepare( 'SHOW TABLES LIKE %s', $table )
        );

        if ( ! $table_exists ) {
            return 0;
        }

        $count = $wpdb->get_var(
            "SELECT COUNT(DISTINCT user_id)
             FROM {$table}
             WHERE item_type = 'lp_course'"
        );

        return (int) $count;
    }

    /**
     * Lấy số lượng khóa học đã được hoàn thành (status = 'completed').
     *
     * Truy vấn bảng learnpress_user_items để đếm số bản ghi
     * có item_type = 'lp_course' và status = 'completed'.
     * Mỗi bản ghi đại diện cho một lượt hoàn thành của một học viên
     * với một khóa học cụ thể.
     *
     * @return int Tổng số lượt hoàn thành khóa học.
     */
    public function get_completed_courses_count() {
        global $wpdb;

        $table = $wpdb->prefix . 'learnpress_user_items';

        $table_exists = $wpdb->get_var(
            $wpdb->prepare( 'SHOW TABLES LIKE %s', $table )
        );

        if ( ! $table_exists ) {
            return 0;
        }

        $count = $wpdb->get_var(
            "SELECT COUNT(*)
             FROM {$table}
             WHERE item_type = 'lp_course'
               AND status    = 'completed'"
        );

        return (int) $count;
    }

    /**
     * Tổng hợp tất cả thống kê vào một mảng.
     *
     * @return array {
     *     @type int $total_courses       Tổng số khóa học.
     *     @type int $total_students      Tổng số học viên.
     *     @type int $completed_courses   Số lượt hoàn thành khóa học.
     * }
     */
    public function get_all_stats() {
        return array(
            'total_courses'     => $this->get_total_courses(),
            'total_students'    => $this->get_total_enrolled_students(),
            'completed_courses' => $this->get_completed_courses_count(),
        );
    }

    // =========================================================
    // PHẦN 2: ENQUEUE STYLES
    // =========================================================

    /**
     * Enqueue CSS cho trang Admin Dashboard.
     *
     * @param string $hook Hook của trang admin hiện tại.
     */
    public function enqueue_admin_styles( $hook ) {
        // Chỉ load CSS ở trang Dashboard (index.php)
        if ( 'index.php' !== $hook ) {
            return;
        }
        wp_enqueue_style(
            'lp-stats-addon-admin',
            LP_STATS_ADDON_URL . 'assets/css/admin-widget.css',
            array(),
            LP_STATS_ADDON_VERSION
        );
    }

    /**
     * Enqueue CSS cho Frontend (Shortcode).
     */
    public function enqueue_frontend_styles() {
        wp_enqueue_style(
            'lp-stats-addon-frontend',
            LP_STATS_ADDON_URL . 'assets/css/frontend-stats.css',
            array(),
            LP_STATS_ADDON_VERSION
        );
    }

    // =========================================================
    // PHẦN 3: DASHBOARD WIDGET
    // =========================================================

    /**
     * Đăng ký Dashboard Widget vào trang quản trị WordPress.
     *
     * Sử dụng wp_add_dashboard_widget() – hàm chuẩn của WordPress
     * để thêm widget vào trang Dashboard mà không cần can thiệp
     * vào core hoặc plugin LearnPress.
     */
    public function register_dashboard_widget() {
        wp_add_dashboard_widget(
            'lp_stats_addon_widget',                    // Widget ID (duy nhất)
            '📊 LearnPress – Thống Kê Tổng Quan',       // Tiêu đề hiển thị
            array( $this, 'render_dashboard_widget' )   // Callback hàm render
        );
    }

    /**
     * Render nội dung HTML cho Dashboard Widget.
     */
    public function render_dashboard_widget() {
        $stats = $this->get_all_stats();
        ?>
        <div class="lp-stats-widget-wrap">
            <div class="lp-stats-grid">

                <div class="lp-stats-card lp-stats-card--courses">
                    <div class="lp-stats-card__icon">🎓</div>
                    <div class="lp-stats-card__body">
                        <span class="lp-stats-card__number"><?php echo esc_html( $stats['total_courses'] ); ?></span>
                        <span class="lp-stats-card__label"><?php esc_html_e( 'Tổng số Khóa học', 'lp-stats-addon' ); ?></span>
                    </div>
                </div>

                <div class="lp-stats-card lp-stats-card--students">
                    <div class="lp-stats-card__icon">👩‍🎓</div>
                    <div class="lp-stats-card__body">
                        <span class="lp-stats-card__number"><?php echo esc_html( $stats['total_students'] ); ?></span>
                        <span class="lp-stats-card__label"><?php esc_html_e( 'Học viên đã Đăng ký', 'lp-stats-addon' ); ?></span>
                    </div>
                </div>

                <div class="lp-stats-card lp-stats-card--completed">
                    <div class="lp-stats-card__icon">✅</div>
                    <div class="lp-stats-card__body">
                        <span class="lp-stats-card__number"><?php echo esc_html( $stats['completed_courses'] ); ?></span>
                        <span class="lp-stats-card__label"><?php esc_html_e( 'Lượt Hoàn thành KH', 'lp-stats-addon' ); ?></span>
                    </div>
                </div>

            </div>
            <p class="lp-stats-updated">
                <?php
                printf(
                    /* translators: %s: datetime */
                    esc_html__( 'Cập nhật lúc: %s', 'lp-stats-addon' ),
                    esc_html( current_time( 'd/m/Y H:i:s' ) )
                );
                ?>
            </p>
        </div>
        <?php
    }

    // =========================================================
    // PHẦN 4: SHORTCODE [lp_total_stats]
    // =========================================================

    /**
     * Render Shortcode [lp_total_stats] cho Frontend.
     *
     * Shortcode này không nhận tham số (attributes).
     * Trả về HTML dạng chuỗi (output buffering) để WordPress
     * có thể chèn vào bất kỳ vị trí nào trên trang.
     *
     * Cách dùng: [lp_total_stats]
     *
     * @param array  $atts    Mảng thuộc tính shortcode (chưa dùng).
     * @param string $content Nội dung bên trong shortcode (chưa dùng).
     * @return string HTML output.
     */
    public function render_shortcode( $atts = array(), $content = '' ) {
        $stats = $this->get_all_stats();

        ob_start();
        ?>
        <div class="lp-stats-shortcode">
            <h3 class="lp-stats-shortcode__title">📊 Thống Kê Khóa Học</h3>
            <div class="lp-stats-shortcode__grid">

                <div class="lp-stats-sc-item">
                    <span class="lp-stats-sc-item__icon">🎓</span>
                    <strong class="lp-stats-sc-item__count"><?php echo esc_html( $stats['total_courses'] ); ?></strong>
                    <span class="lp-stats-sc-item__label"><?php esc_html_e( 'Khóa học', 'lp-stats-addon' ); ?></span>
                </div>

                <div class="lp-stats-sc-item">
                    <span class="lp-stats-sc-item__icon">👩‍🎓</span>
                    <strong class="lp-stats-sc-item__count"><?php echo esc_html( $stats['total_students'] ); ?></strong>
                    <span class="lp-stats-sc-item__label"><?php esc_html_e( 'Học viên', 'lp-stats-addon' ); ?></span>
                </div>

                <div class="lp-stats-sc-item">
                    <span class="lp-stats-sc-item__icon">✅</span>
                    <strong class="lp-stats-sc-item__count"><?php echo esc_html( $stats['completed_courses'] ); ?></strong>
                    <span class="lp-stats-sc-item__label"><?php esc_html_e( 'Hoàn thành', 'lp-stats-addon' ); ?></span>
                </div>

            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * Khởi động plugin sau khi tất cả plugins được load.
 * Sử dụng hook 'plugins_loaded' để đảm bảo LearnPress
 * đã được khởi tạo trước khi plugin này chạy.
 */
add_action( 'plugins_loaded', function () {
    LP_Stats_Addon::get_instance();
} );
