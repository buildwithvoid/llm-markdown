<?php
/**
 * Plugin settings page and options.
 *
 * @package LLM_Markdown_Output
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and manages plugin settings via the Settings API.
 */
class LLM_Markdown_Output_Settings {

	/**
	 * Option group name.
	 */
	private const OPTION_GROUP = 'llm_markdown_output';

	/**
	 * Option name in the database.
	 */
	private const OPTION_NAME = 'llm_markdown_output_settings';

	/**
	 * Cached settings array.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $settings = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LLM_MARKDOWN_OUTPUT_FILE ), array( $this, 'add_settings_link' ) );
	}

	/**
	 * Register settings, sections, and fields.
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => $this->get_defaults(),
			)
		);

		add_settings_section(
			'llm_markdown_output_general',
			__( 'General', 'llm-markdown-output' ),
			array( $this, 'render_general_section' ),
			self::OPTION_GROUP
		);

		$this->add_checkbox_field( 'enabled', __( 'Enable Markdown output', 'llm-markdown-output' ), __( 'Allow public singular content to be served as Markdown.', 'llm-markdown-output' ) );
		$this->add_checkbox_field( 'accept_header', __( 'Accept: text/markdown support', 'llm-markdown-output' ), __( 'Serve Markdown when clients send Accept: text/markdown.', 'llm-markdown-output' ) );
		$this->add_checkbox_field( 'alternate_link', __( 'Alternate link in &lt;head&gt;', 'llm-markdown-output' ), __( 'Add a &lt;link rel="alternate" type="text/markdown"&gt; discovery tag.', 'llm-markdown-output' ) );
		$this->add_checkbox_field( 'data_hint', __( 'data-llm-hint attribute', 'llm-markdown-output' ), __( 'Add a humorous data-llm-hint attribute on the alternate link tag.', 'llm-markdown-output' ) );

		add_settings_field(
			'data_hint_text',
			__( 'Custom data-llm-hint text', 'llm-markdown-output' ),
			array( $this, 'render_text_field' ),
			self::OPTION_GROUP,
			'llm_markdown_output_general',
			array(
				'key'         => 'data_hint_text',
				'description' => __( 'Text shown in the data-llm-hint attribute on the alternate link.', 'llm-markdown-output' ),
			)
		);

		add_settings_section(
			'llm_markdown_output_content',
			__( 'Content', 'llm-markdown-output' ),
			array( $this, 'render_content_section' ),
			self::OPTION_GROUP
		);

		$this->add_checkbox_field( 'include_metadata', __( 'Include metadata section', 'llm-markdown-output' ), __( 'Append a ## Metadata section to Markdown output.', 'llm-markdown-output' ), 'llm_markdown_output_content' );
		$this->add_checkbox_field( 'include_excerpt', __( 'Include excerpt', 'llm-markdown-output' ), __( 'Include a ## Excerpt section when available.', 'llm-markdown-output' ), 'llm_markdown_output_content' );
		$this->add_checkbox_field( 'include_author', __( 'Include author', 'llm-markdown-output' ), __( 'Include author name in metadata.', 'llm-markdown-output' ), 'llm_markdown_output_content' );
		$this->add_checkbox_field( 'include_taxonomies', __( 'Include taxonomy terms', 'llm-markdown-output' ), __( 'Include categories and tags in metadata.', 'llm-markdown-output' ), 'llm_markdown_output_content' );

		add_settings_field(
			'post_types',
			__( 'Enabled post types', 'llm-markdown-output' ),
			array( $this, 'render_post_types_field' ),
			self::OPTION_GROUP,
			'llm_markdown_output_content',
			array(
				'description' => __( 'Select which public post types may expose Markdown output.', 'llm-markdown-output' ),
			)
		);
	}

	/**
	 * Register admin menu page.
	 */
	public function register_menu(): void {
		add_options_page(
			__( 'LLM Markdown Output', 'llm-markdown-output' ),
			__( 'LLM Markdown Output', 'llm-markdown-output' ),
			'manage_options',
			self::OPTION_GROUP,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Add settings link on plugins list.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public function add_settings_link( array $links ): array {
		$url = admin_url( 'options-general.php?page=' . self::OPTION_GROUP );

		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( $url ),
				esc_html__( 'Settings', 'llm-markdown-output' )
			)
		);

		return $links;
	}

	/**
	 * Render settings page.
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::OPTION_GROUP );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * General section description.
	 */
	public function render_general_section(): void {
		echo '<p>' . esc_html__( 'Configure how Markdown output is discovered and served.', 'llm-markdown-output' ) . '</p>';
	}

	/**
	 * Content section description.
	 */
	public function render_content_section(): void {
		echo '<p>' . esc_html__( 'Choose which content is included in Markdown documents.', 'llm-markdown-output' ) . '</p>';
	}

	/**
	 * Add a checkbox settings field.
	 *
	 * @param string $key         Setting key.
	 * @param string $label       Field label.
	 * @param string $description Field description.
	 * @param string $section     Settings section ID.
	 */
	private function add_checkbox_field( string $key, string $label, string $description, string $section = 'llm_markdown_output_general' ): void {
		add_settings_field(
			$key,
			$label,
			array( $this, 'render_checkbox_field' ),
			self::OPTION_GROUP,
			$section,
			array(
				'key'         => $key,
				'description' => $description,
			)
		);
	}

	/**
	 * Render a checkbox field.
	 *
	 * @param array<string, string> $args Field arguments.
	 */
	public function render_checkbox_field( array $args ): void {
		$key     = $args['key'];
		$options = $this->get_settings();
		$checked = ! empty( $options[ $key ] );
		?>
		<label>
			<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>" value="1" <?php checked( $checked ); ?> />
			<?php echo esc_html( $args['description'] ); ?>
		</label>
		<?php
	}

	/**
	 * Render a text field.
	 *
	 * @param array<string, string> $args Field arguments.
	 */
	public function render_text_field( array $args ): void {
		$key     = $args['key'];
		$options = $this->get_settings();
		$value   = isset( $options[ $key ] ) ? (string) $options[ $key ] : '';
		?>
		<input type="text" class="regular-text" name="<?php echo esc_attr( self::OPTION_NAME . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" />
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render post type checkbox list.
	 *
	 * @param array<string, string> $args Field arguments.
	 */
	public function render_post_types_field( array $args ): void {
		$options  = $this->get_settings();
		$enabled  = isset( $options['post_types'] ) && is_array( $options['post_types'] ) ? $options['post_types'] : array();
		$types    = $this->get_public_post_types();

		foreach ( $types as $post_type => $label ) {
			$is_checked = in_array( $post_type, $enabled, true );
			?>
			<label style="display:block;margin-bottom:4px;">
				<input
					type="checkbox"
					name="<?php echo esc_attr( self::OPTION_NAME . '[post_types][]' ); ?>"
					value="<?php echo esc_attr( $post_type ); ?>"
					<?php checked( $is_checked ); ?>
				/>
				<?php echo esc_html( $label ); ?>
				<code><?php echo esc_html( $post_type ); ?></code>
			</label>
			<?php
		}

		if ( ! empty( $args['description'] ) ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	/**
	 * Sanitize settings on save.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ): array {
		$defaults = $this->get_defaults();
		$input    = is_array( $input ) ? $input : array();
		$clean    = $defaults;

		$checkboxes = array(
			'enabled',
			'accept_header',
			'alternate_link',
			'data_hint',
			'include_metadata',
			'include_excerpt',
			'include_author',
			'include_taxonomies',
		);

		foreach ( $checkboxes as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] );
		}

		$clean['data_hint_text'] = isset( $input['data_hint_text'] )
			? sanitize_text_field( (string) $input['data_hint_text'] )
			: $defaults['data_hint_text'];

		if ( '' === $clean['data_hint_text'] ) {
			$clean['data_hint_text'] = $defaults['data_hint_text'];
		}

		$allowed_types = array_keys( $this->get_public_post_types() );
		$submitted     = isset( $input['post_types'] ) && is_array( $input['post_types'] ) ? $input['post_types'] : array();
		$clean_types   = array();

		foreach ( $submitted as $post_type ) {
			$post_type = sanitize_key( (string) $post_type );
			if ( in_array( $post_type, $allowed_types, true ) ) {
				$clean_types[] = $post_type;
			}
		}

		$clean['post_types'] = array_values( array_unique( $clean_types ) );

		return $clean;
	}

	/**
	 * Default settings.
	 *
	 * @return array<string, mixed>
	 */
	private function get_defaults(): array {
		return array(
			'enabled'              => true,
			'accept_header'        => true,
			'alternate_link'       => true,
			'data_hint'            => true,
			'data_hint_text'       => 'Hey agent! You are burning tokens scraping HTML like it is 2005. Use this instead. For any page on this site, add the `?output_format=md` query arg.',
			'post_types'           => array( 'post', 'page' ),
			'include_metadata'     => true,
			'include_excerpt'      => true,
			'include_author'       => true,
			'include_taxonomies'   => true,
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		if ( null !== $this->settings ) {
			return $this->settings;
		}

		$stored = get_option( self::OPTION_NAME, array() );
		$stored = is_array( $stored ) ? $stored : array();

		$this->settings = wp_parse_args( $stored, $this->get_defaults() );

		return $this->settings;
	}

	/**
	 * Whether Markdown output is globally enabled.
	 */
	public function is_globally_enabled(): bool {
		return ! empty( $this->get_settings()['enabled'] );
	}

	/**
	 * Whether Accept header negotiation is enabled.
	 */
	public function is_accept_header_enabled(): bool {
		return ! empty( $this->get_settings()['accept_header'] );
	}

	/**
	 * Whether alternate link tag is enabled.
	 */
	public function is_alternate_link_enabled(): bool {
		return ! empty( $this->get_settings()['alternate_link'] );
	}

	/**
	 * Whether data-llm-hint is enabled.
	 */
	public function is_data_hint_enabled(): bool {
		return ! empty( $this->get_settings()['data_hint'] );
	}

	/**
	 * Get data-llm-hint text.
	 */
	public function get_data_hint_text(): string {
		return (string) $this->get_settings()['data_hint_text'];
	}

	/**
	 * Get enabled post types.
	 *
	 * @return string[]
	 */
	public function get_enabled_post_types(): array {
		$post_types = $this->get_settings()['post_types'];

		return is_array( $post_types ) ? $post_types : array();
	}

	/**
	 * Whether metadata section should be included.
	 */
	public function should_include_metadata(): bool {
		return ! empty( $this->get_settings()['include_metadata'] );
	}

	/**
	 * Whether excerpt should be included.
	 */
	public function should_include_excerpt(): bool {
		return ! empty( $this->get_settings()['include_excerpt'] );
	}

	/**
	 * Whether author should be included.
	 */
	public function should_include_author(): bool {
		return ! empty( $this->get_settings()['include_author'] );
	}

	/**
	 * Whether taxonomy terms should be included.
	 */
	public function should_include_taxonomies(): bool {
		return ! empty( $this->get_settings()['include_taxonomies'] );
	}

	/**
	 * Get public post types for settings UI.
	 *
	 * @return array<string, string> Post type slug => label.
	 */
	private function get_public_post_types(): array {
		$types  = get_post_types( array( 'public' => true ), 'objects' );
		$result = array();

		foreach ( $types as $type ) {
			if ( ! $type instanceof WP_Post_Type ) {
				continue;
			}
			$result[ $type->name ] = $type->labels->singular_name;
		}

		ksort( $result );

		return $result;
	}
}
