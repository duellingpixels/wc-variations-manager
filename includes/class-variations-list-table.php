<?php
/**
 * Variations list table.
 *
 * @package WC_Variations_Manager
 */

namespace WC_Variations_Manager;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Custom WP_List_Table for product variations.
 */
class Variations_List_Table extends \WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => __( 'variation', 'wc-variations-manager' ),
				'plural'   => __( 'variations', 'wc-variations-manager' ),
				'ajax'     => false,
			)
		);
	}

	/**
	 * Define table columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'             => '<input type="checkbox">',
			'image'          => __( 'Image', 'wc-variations-manager' ),
			'parent_product' => __( 'Parent Product', 'wc-variations-manager' ),
			'variation_name' => __( 'Variation', 'wc-variations-manager' ),
			'sku'            => __( 'SKU', 'wc-variations-manager' ),
			'regular_price'  => __( 'Regular Price', 'wc-variations-manager' ),
			'sale_price'     => __( 'Sale Price', 'wc-variations-manager' ),
			'stock'          => __( 'Stock', 'wc-variations-manager' ),
			'status'         => __( 'Status', 'wc-variations-manager' ),
			'date'           => __( 'Date', 'wc-variations-manager' ),
		);
	}

	/**
	 * Define sortable columns.
	 *
	 * @return array
	 */
	public function get_sortable_columns() {
		return array(
			'variation_name' => array( 'title', false ),
			'parent_product' => array( 'parent', false ),
			'sku'            => array( 'sku', false ),
			'regular_price'  => array( 'regular_price', false ),
			'sale_price'     => array( 'sale_price', false ),
			'stock'          => array( 'stock', false ),
			'date'           => array( 'date', true ),
		);
	}

	/**
	 * Get stock status view links with counts.
	 *
	 * @return array
	 */
	protected function get_views() {
		$current = isset( $_GET['stock_status'] ) ? sanitize_text_field( wp_unslash( $_GET['stock_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$statuses = array(
			''            => __( 'All', 'wc-variations-manager' ),
			'instock'     => __( 'In stock', 'wc-variations-manager' ),
			'outofstock'  => __( 'Out of stock', 'wc-variations-manager' ),
			'onbackorder' => __( 'On backorder', 'wc-variations-manager' ),
		);

		$views = array();
		foreach ( $statuses as $status => $label ) {
			$count = $this->get_variation_count( $status );
			$class = ( $current === $status ) ? 'current' : '';

			$url = add_query_arg(
				array(
					'post_type'    => 'product',
					'page'         => 'wcvm-variations',
					'stock_status' => $status,
				),
				admin_url( 'edit.php' )
			);

			if ( '' === $status ) {
				$url = remove_query_arg( 'stock_status', $url );
			}

			$views[ $status ?: 'all' ] = sprintf(
				'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
				esc_url( $url ),
				esc_attr( $class ),
				esc_html( $label ),
				$count
			);
		}

		return $views;
	}

	/**
	 * Get the count of variations by stock status.
	 *
	 * @param string $stock_status The stock status to count, or empty for all.
	 * @return int
	 */
	private function get_variation_count( $stock_status = '' ) {
		$args = array(
			'post_type'      => 'product_variation',
			'post_status'    => array( 'publish', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => false,
		);

		if ( '' !== $stock_status ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'   => '_stock_status',
					'value' => $stock_status,
				),
			);
		}

		$query = new \WP_Query( $args );
		return (int) $query->found_posts;
	}

	/**
	 * Search for variation IDs matching the search term across multiple dimensions.
	 *
	 * Searches: variation title, parent product title, SKU, and variation description.
	 *
	 * @param string $search The search term.
	 * @return array Array of matching variation post IDs.
	 */
	private function search_variations( $search ) {
		$variation_ids = array();

		// 1. Search by variation title/content.
		$title_query = new \WP_Query(
			array(
				'post_type'      => 'product_variation',
				'post_status'    => array( 'publish', 'private' ),
				's'              => $search,
				'fields'         => 'ids',
				'posts_per_page' => 500,
				'no_found_rows'  => true,
			)
		);
		$variation_ids = array_merge( $variation_ids, $title_query->posts );

		// 2. Search by parent product title.
		$parent_query = new \WP_Query(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				's'              => $search,
				'fields'         => 'ids',
				'posts_per_page' => 500,
				'no_found_rows'  => true,
			)
		);
		if ( ! empty( $parent_query->posts ) ) {
			$children_query = new \WP_Query(
				array(
					'post_type'       => 'product_variation',
					'post_status'     => array( 'publish', 'private' ),
					'post_parent__in' => $parent_query->posts,
					'fields'          => 'ids',
					'posts_per_page'  => -1,
					'no_found_rows'   => true,
				)
			);
			$variation_ids = array_merge( $variation_ids, $children_query->posts );
		}

		// 3. Search by SKU.
		$sku_query = new \WP_Query(
			array(
				'post_type'      => 'product_variation',
				'post_status'    => array( 'publish', 'private' ),
				'fields'         => 'ids',
				'posts_per_page' => 500,
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_sku',
						'value'   => $search,
						'compare' => 'LIKE',
					),
				),
			)
		);
		$variation_ids = array_merge( $variation_ids, $sku_query->posts );

		// 4. Search by variation description.
		$desc_query = new \WP_Query(
			array(
				'post_type'      => 'product_variation',
				'post_status'    => array( 'publish', 'private' ),
				'fields'         => 'ids',
				'posts_per_page' => 500,
				'no_found_rows'  => true,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_variation_description',
						'value'   => $search,
						'compare' => 'LIKE',
					),
				),
			)
		);
		$variation_ids = array_merge( $variation_ids, $desc_query->posts );

		return array_unique( array_map( 'absint', $variation_ids ) );
	}

	/**
	 * Render the extra table navigation (filters).
	 *
	 * @param string $which Top or bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}

		$current_stock  = isset( $_GET['stock_status'] ) ? sanitize_text_field( wp_unslash( $_GET['stock_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_parent = isset( $_GET['parent_product'] ) ? absint( $_GET['parent_product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_status = isset( $_GET['variation_status'] ) ? sanitize_text_field( wp_unslash( $_GET['variation_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="alignleft actions">
			<select name="stock_status">
				<option value=""><?php esc_html_e( 'All stock statuses', 'wc-variations-manager' ); ?></option>
				<option value="instock" <?php selected( $current_stock, 'instock' ); ?>><?php esc_html_e( 'In stock', 'wc-variations-manager' ); ?></option>
				<option value="outofstock" <?php selected( $current_stock, 'outofstock' ); ?>><?php esc_html_e( 'Out of stock', 'wc-variations-manager' ); ?></option>
				<option value="onbackorder" <?php selected( $current_stock, 'onbackorder' ); ?>><?php esc_html_e( 'On backorder', 'wc-variations-manager' ); ?></option>
			</select>

			<?php
			$variable_products = wc_get_products(
				array(
					'type'   => 'variable',
					'limit'  => -1,
					'return' => 'ids',
				)
			);
			?>
			<select name="parent_product">
				<option value=""><?php esc_html_e( 'All products', 'wc-variations-manager' ); ?></option>
				<?php foreach ( $variable_products as $product_id ) : ?>
					<option value="<?php echo esc_attr( $product_id ); ?>" <?php selected( $current_parent, $product_id ); ?>>
						<?php echo esc_html( get_the_title( $product_id ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>

			<select name="variation_status">
				<option value=""><?php esc_html_e( 'All statuses', 'wc-variations-manager' ); ?></option>
				<option value="enabled" <?php selected( $current_status, 'enabled' ); ?>><?php esc_html_e( 'Enabled', 'wc-variations-manager' ); ?></option>
				<option value="disabled" <?php selected( $current_status, 'disabled' ); ?>><?php esc_html_e( 'Disabled', 'wc-variations-manager' ); ?></option>
			</select>

			<?php submit_button( __( 'Filter', 'wc-variations-manager' ), '', 'filter_action', false ); ?>
		</div>
		<?php
	}

	/**
	 * Prepare items for display. Runs the main query with filters and sorting.
	 */
	public function prepare_items() {
		$per_page = Admin_Menu::clamp_per_page(
			$this->get_items_per_page( Admin_Menu::PER_PAGE_OPTION, Admin_Menu::PER_PAGE_DEFAULT )
		);
		$paged    = $this->get_pagenum();

		$args = array(
			'post_type'      => 'product_variation',
			'post_status'    => array( 'publish', 'private' ),
			'posts_per_page' => $per_page,
			'paged'          => $paged,
		);

		// Stock status filter.
		$stock_status = isset( $_GET['stock_status'] ) ? sanitize_text_field( wp_unslash( $_GET['stock_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $stock_status && in_array( $stock_status, array( 'instock', 'outofstock', 'onbackorder' ), true ) ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'   => '_stock_status',
					'value' => $stock_status,
				),
			);
		}

		// Parent product filter.
		$parent_product = isset( $_GET['parent_product'] ) ? absint( $_GET['parent_product'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $parent_product > 0 ) {
			$args['post_parent'] = $parent_product;
		}

		// Enabled/Disabled filter.
		$variation_status = isset( $_GET['variation_status'] ) ? sanitize_text_field( wp_unslash( $_GET['variation_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'enabled' === $variation_status ) {
			$args['post_status'] = 'publish';
		} elseif ( 'disabled' === $variation_status ) {
			$args['post_status'] = 'private';
		}

		// Search.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $search ) {
			$matching_ids = $this->search_variations( $search );

			if ( ! empty( $matching_ids ) ) {
				$args['post__in'] = $matching_ids;
			} else {
				// No results - force empty result set.
				$args['post__in'] = array( 0 );
			}
		}

		// Sorting.
		$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : 'date'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order   = isset( $_GET['order'] ) ? sanitize_text_field( wp_unslash( $_GET['order'] ) ) : 'desc'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		switch ( $orderby ) {
			case 'sku':
				$args['meta_key'] = '_sku'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = 'meta_value';
				break;
			case 'regular_price':
				$args['meta_key'] = '_regular_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = 'meta_value_num';
				break;
			case 'sale_price':
				$args['meta_key'] = '_sale_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = 'meta_value_num';
				break;
			case 'stock':
				$args['meta_key'] = '_stock'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$args['orderby']  = 'meta_value_num';
				break;
			case 'parent':
				$args['orderby'] = 'parent';
				break;
			case 'title':
				$args['orderby'] = 'title';
				break;
			default:
				$args['orderby'] = 'date';
				break;
		}
		$args['order'] = in_array( strtoupper( $order ), array( 'ASC', 'DESC' ), true ) ? strtoupper( $order ) : 'DESC';

		$query = new \WP_Query( $args );

		$this->items = $query->posts;

		$this->set_pagination_args(
			array(
				'total_items' => $query->found_posts,
				'per_page'    => $per_page,
				'total_pages' => $query->max_num_pages,
			)
		);
	}

	/**
	 * Checkbox column.
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="variation_ids[]" value="%d">', absint( $item->ID ) );
	}

	/**
	 * Default column handler.
	 *
	 * @param \WP_Post $item        The current variation post.
	 * @param string   $column_name The column slug.
	 * @return string
	 */
	protected function column_default( $item, $column_name ) {
		return '';
	}

	/**
	 * Image column.
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_image( $item ) {
		$variation = wc_get_product( $item->ID );
		if ( ! $variation ) {
			return '';
		}

		$image_id = $variation->get_image_id();
		if ( ! $image_id ) {
			$parent = wc_get_product( $variation->get_parent_id() );
			if ( $parent ) {
				$image_id = $parent->get_image_id();
			}
		}

		if ( $image_id ) {
			return wp_get_attachment_image( $image_id, array( 40, 40 ), false, array( 'class' => 'wcvm-thumbnail' ) );
		}

		return '<span class="wcvm-placeholder-image dashicons dashicons-format-image"></span>';
	}

	/**
	 * Variation name column with row actions.
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_variation_name( $item ) {
		$variation = wc_get_product( $item->ID );
		if ( ! $variation ) {
			return '';
		}

		$attributes    = $variation->get_attributes();
		$attr_parts    = array();
		$parent        = wc_get_product( $variation->get_parent_id() );
		$parent_attrs  = $parent ? $parent->get_attributes() : array();

		foreach ( $attributes as $attr_key => $attr_value ) {
			$label = $attr_key;
			if ( isset( $parent_attrs[ $attr_key ] ) ) {
				$attribute = $parent_attrs[ $attr_key ];
				$label     = wc_attribute_label( $attribute->get_name() );
			}
			$attr_parts[] = sprintf( '%s: %s', $label, $attr_value );
		}

		$name = sprintf( '#%d', $item->ID );
		if ( ! empty( $attr_parts ) ) {
			$name .= ' — ' . implode( ', ', $attr_parts );
		}

		$edit_url = admin_url(
			sprintf( 'post.php?post=%d&action=edit', $variation->get_parent_id() )
		) . '#variation-' . absint( $item->ID );

		$output = sprintf(
			'<a href="%s" class="row-title">%s</a>',
			esc_url( $edit_url ),
			esc_html( $name )
		);

		// Row actions.
		$actions = array(
			'edit'       => sprintf(
				'<a href="%s">%s</a>',
				esc_url( $edit_url ),
				esc_html__( 'Edit', 'wc-variations-manager' )
			),
			'quick_edit' => sprintf(
				'<button type="button" class="button-link wcvm-quick-edit-trigger" data-variation-id="%d">%s</button>',
				absint( $item->ID ),
				esc_html__( 'Quick Edit', 'wc-variations-manager' )
			),
		);

		return $output . $this->row_actions( $actions, false );
	}

	/**
	 * Parent product column.
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_parent_product( $item ) {
		$parent_id = wp_get_post_parent_id( $item->ID );
		if ( ! $parent_id ) {
			return '—';
		}

		$edit_url = admin_url( sprintf( 'post.php?post=%d&action=edit', $parent_id ) );
		return sprintf(
			'<a href="%s">%s</a>',
			esc_url( $edit_url ),
			esc_html( get_the_title( $parent_id ) )
		);
	}

	/**
	 * SKU column.
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_sku( $item ) {
		$variation = wc_get_product( $item->ID );
		if ( ! $variation ) {
			return '';
		}

		$sku = $variation->get_sku();
		return '' !== $sku ? esc_html( $sku ) : '<span class="wcvm-empty">—</span>';
	}

	/**
	 * Regular price column (inline editable).
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_regular_price( $item ) {
		$variation = wc_get_product( $item->ID );
		if ( ! $variation ) {
			return '';
		}

		$price = $variation->get_regular_price();
		$display = '' !== $price ? wp_strip_all_tags( wc_price( $price ) ) : '—';

		return sprintf(
			'<span class="wcvm-editable" data-field="regular_price" data-id="%d" data-value="%s">%s</span>',
			absint( $item->ID ),
			esc_attr( $price ),
			esc_html( $display )
		);
	}

	/**
	 * Sale price column (inline editable).
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_sale_price( $item ) {
		$variation = wc_get_product( $item->ID );
		if ( ! $variation ) {
			return '';
		}

		$price = $variation->get_sale_price();
		$display = '' !== $price ? wp_strip_all_tags( wc_price( $price ) ) : '—';

		return sprintf(
			'<span class="wcvm-editable" data-field="sale_price" data-id="%d" data-value="%s">%s</span>',
			absint( $item->ID ),
			esc_attr( $price ),
			esc_html( $display )
		);
	}

	/**
	 * Stock column (inline editable quantity, badge for status).
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_stock( $item ) {
		$variation = wc_get_product( $item->ID );
		if ( ! $variation ) {
			return '';
		}

		$stock_status = $variation->get_stock_status();
		$stock_qty    = $variation->get_stock_quantity();

		$status_labels = array(
			'instock'     => __( 'In stock', 'wc-variations-manager' ),
			'outofstock'  => __( 'Out of stock', 'wc-variations-manager' ),
			'onbackorder' => __( 'On backorder', 'wc-variations-manager' ),
		);

		$label = isset( $status_labels[ $stock_status ] ) ? $status_labels[ $stock_status ] : $stock_status;

		$badge = sprintf(
			'<mark class="wcvm-stock-badge wcvm-stock--%s">%s</mark>',
			esc_attr( $stock_status ),
			esc_html( $label )
		);

		$qty = '';
		if ( Quick_Editor::manages_own_stock( $variation ) ) {
			// The variation keeps its own quantity, so it can be edited here.
			$qty = sprintf(
				' <span class="wcvm-editable" data-field="stock_quantity" data-id="%d" data-value="%s">%s</span>',
				absint( $item->ID ),
				esc_attr( (string) $stock_qty ),
				esc_html( (string) $stock_qty )
			);
		} elseif ( $variation->managing_stock() ) {
			// The quantity comes from the parent product. Show it, read-only.
			$qty = ' ' . esc_html( (string) $stock_qty );
		}

		return $badge . $qty;
	}

	/**
	 * Status column (enabled/disabled).
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_status( $item ) {
		if ( 'publish' === $item->post_status ) {
			return sprintf(
				'<span class="wcvm-status wcvm-status--enabled">&#x25CF; %s</span>',
				esc_html__( 'Enabled', 'wc-variations-manager' )
			);
		}

		return sprintf(
			'<span class="wcvm-status wcvm-status--disabled">&#x25CF; %s</span>',
			esc_html__( 'Disabled', 'wc-variations-manager' )
		);
	}

	/**
	 * Date column.
	 *
	 * @param \WP_Post $item The current variation post.
	 * @return string
	 */
	protected function column_date( $item ) {
		$created  = get_the_date( 'Y-m-d', $item );
		$modified = get_the_modified_date( 'Y-m-d', $item );

		$output = esc_html( $created );
		if ( $modified !== $created ) {
			$output .= '<br><span class="wcvm-date-modified">';
			$output .= sprintf(
				/* translators: %s: modification date */
				esc_html__( 'Modified: %s', 'wc-variations-manager' ),
				esc_html( $modified )
			);
			$output .= '</span>';
		}

		return $output;
	}

	/**
	 * Generate the data attributes for quick edit on each row.
	 *
	 * @param object $item        The current item.
	 * @param string $column_name Current column name.
	 * @param string $primary     Primary column name.
	 * @return string
	 */
	protected function handle_row_actions( $item, $column_name, $primary ) {
		return '';
	}

	/**
	 * Output a single row with data attributes for quick edit.
	 *
	 * @param object $item The current item.
	 */
	public function single_row( $item ) {
		$variation = wc_get_product( $item->ID );
		$data_attrs = '';

		if ( $variation ) {
			$data_attrs = sprintf(
				' data-variation-id="%d" data-regular-price="%s" data-sale-price="%s" data-stock-status="%s" data-stock-quantity="%s" data-sku="%s" data-enabled="%s" data-manage-stock="%s"',
				absint( $item->ID ),
				esc_attr( $variation->get_regular_price() ),
				esc_attr( $variation->get_sale_price() ),
				esc_attr( $variation->get_stock_status() ),
				esc_attr( (string) $variation->get_stock_quantity() ),
				// The variation's own SKU only, never the parent's.
				esc_attr( $variation->get_sku( 'edit' ) ),
				esc_attr( 'publish' === $item->post_status ? '1' : '0' ),
				esc_attr( Quick_Editor::manages_own_stock( $variation ) ? '1' : '0' )
			);
		}

		printf( '<tr id="variation-%d"%s>', absint( $item->ID ), $data_attrs );
		$this->single_row_columns( $item );
		echo '</tr>';
	}

	/**
	 * Message to display when no variations are found.
	 */
	public function no_items() {
		esc_html_e( 'No variations found.', 'wc-variations-manager' );
	}
}
