# Strategy Lab Toolkit

Plugin gồm nhiều tính năng nhỏ cho website khách hàng của Strategy Lab. Mỗi tính năng là một module riêng, mặc định tắt. Module tắt thì không tải code.

## Thêm một tính năng

Tạo `modules/ten-tinh-nang/module.php`. Không cần sửa file nào khác.

```php
<?php
defined( 'ABSPATH' ) || exit;

return new class() extends StrategyLab\Toolkit\Module {

	public function title(): string {
		return 'Announcement bar';
	}

	public function description(): string {
		return 'Shows a short message at the top of the site.';
	}

	public function group(): string {
		return 'Content';
	}

	public function fields(): array {
		return array(
			'message' => array(
				'type'   => 'text',
				'label'  => 'Message',
				'client' => true, // Khách được sửa ô này.
			),
		);
	}

	public function boot(): void {
		add_action( 'wp_body_open', array( $this, 'render' ) );
	}

	public function render(): void {
		if ( $this->get( 'message' ) ) {
			echo '<div class="slab-bar">' . esc_html( $this->get( 'message' ) ) . '</div>';
		}
	}
};
```

- Tên thư mục chỉ dùng chữ thường, số và dấu gạch ngang. Đừng đổi tên sau khi phát hành, vì cài đặt được lưu theo tên này.
- Loại ô: `checkbox`, `text`, `textarea`, `url`, `email`, `number`, `select`, `multi`. Khung tự tạo giao diện, kiểm tra quyền và làm sạch dữ liệu khi lưu.
- Khi in ra màn hình, luôn dùng `esc_html()`, `esc_attr()` hoặc `esc_url()`.
- Code chỉ dành cho một khách thì đặt trong plugin riêng của khách đó.

## Ai thấy gì

| | Nhân viên Strategy Lab | Khách |
|---|---|---|
| Menu **Strategy Lab** | Có | Không |
| Menu **Site options** (chỉ các ô `'client' => true`) | Không, đã có trong menu chính | Có |

Nhân viên là tài khoản Administrator có email đuôi `@strategylab.ca`. Không cần xác thực thêm. Trong code, dùng `current_user_can( 'slab_manage' )`.

Administrator nào cũng có thể tạo tài khoản với đuôi email này, nên đừng lưu mật khẩu hay API key bí mật trong cài đặt của module.

## Cài đặt chung cho mọi site

Sửa `config/defaults.php` rồi phát hành bản mới. Mọi site nhận giá trị mới, trừ những mục đã chỉnh riêng. Có thể chép cài đặt giữa các site bằng nút Download/Import hoặc `wp slab export` và `wp slab import <file>`.

## Khi có sự cố

- Module gây lỗi PHP nghiêm trọng sẽ tự dừng. Nó được thử lại khi bạn lưu cài đặt hoặc cài bản mới.
- Tắt mọi module: thêm `define( 'SLAB_SAFE_MODE', true );` vào `wp-config.php`.

## Thiết lập update (một lần)

1. Tạo repo GitHub public.
2. Chạy `node tools/release.mjs keygen`. Sao lưu file khóa ở nơi an toàn, không đưa lên GitHub. Mất khóa thì các site đã cài không nhận được update nữa và phải cài tay.
3. Điền `repo` và `public_key` vào `config/update.php`.

Làm các bước này **trước khi** cài plugin lên site khách.

## Phát hành bản mới

1. Tăng version ở cả hai chỗ trong `strategylab-toolkit.php`.
2. Chạy `node tools/release.mjs build "Nội dung thay đổi"`.
3. Commit code (chưa gồm `update.json`), tạo Release `v1.1.0` và tải lên `dist/strategylab-toolkit.zip`.
4. Push `update.json` lên nhánh `main`. Từ lúc này các site thấy bản mới.
5. Trong MainWP: Sync, update site thử nghiệm trước, rồi mới update các site còn lại theo đợt.
