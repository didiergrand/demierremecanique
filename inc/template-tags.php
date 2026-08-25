<?php
/**
 * Custom template tags for this theme
 *
 * Eventually, some of the functionality here could be replaced by core features.
 *
 * @package Demierre_mecanique
 */

if ( ! function_exists( 'demierre_mecanique_posted_on' ) ) :
	/**
	 * Prints HTML with meta information for the current post-date/time.
	 */
	function demierre_mecanique_posted_on() {
		$time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
		if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
			$time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated" datetime="%3$s">%4$s</time>';
		}

		$time_string = sprintf(
			$time_string,
			esc_attr( get_the_date( DATE_W3C ) ),
			esc_html( get_the_date() ),
			esc_attr( get_the_modified_date( DATE_W3C ) ),
			esc_html( get_the_modified_date() )
		);

		$posted_on = sprintf(
			/* translators: %s: post date. */
			esc_html_x( 'Posted on %s', 'post date', 'demierre-mecanique' ),
			'<a href="' . esc_url( get_permalink() ) . '" rel="bookmark">' . $time_string . '</a>'
		);

		echo '<span class="posted-on">' . $posted_on . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	}
endif;

if ( ! function_exists( 'demierre_mecanique_posted_by' ) ) :
	/**
	 * Prints HTML with meta information for the current author.
	 */
	function demierre_mecanique_posted_by() {
		$byline = sprintf(
			/* translators: %s: post author. */
			esc_html_x( 'by %s', 'post author', 'demierre-mecanique' ),
			'<span class="author vcard"><a class="url fn n" href="' . esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( get_the_author() ) . '</a></span>'
		);

		echo '<span class="byline"> ' . $byline . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

	}
endif;

if ( ! function_exists( 'demierre_mecanique_entry_footer' ) ) :
	/**
	 * Prints HTML with meta information for the categories, tags and comments.
	 */
	function demierre_mecanique_entry_footer() {
		// Hide category and tag text for pages.
		if ( 'post' === get_post_type() ) {
			/* translators: used between list items, there is a space after the comma */
			$categories_list = get_the_category_list( esc_html__( ', ', 'demierre-mecanique' ) );
			if ( $categories_list ) {
				/* translators: 1: list of categories. */
				printf( '<span class="cat-links">' . esc_html__( 'Posted in %1$s', 'demierre-mecanique' ) . '</span>', $categories_list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			/* translators: used between list items, there is a space after the comma */
			$tags_list = get_the_tag_list( '', esc_html_x( ', ', 'list item separator', 'demierre-mecanique' ) );
			if ( $tags_list ) {
				/* translators: 1: list of tags. */
				printf( '<span class="tags-links">' . esc_html__( 'Tagged %1$s', 'demierre-mecanique' ) . '</span>', $tags_list ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}

		if ( ! is_single() && ! post_password_required() && ( comments_open() || get_comments_number() ) ) {
			echo '<span class="comments-link">';
			comments_popup_link(
				sprintf(
					wp_kses(
						/* translators: %s: post title */
						__( 'Leave a Comment<span class="screen-reader-text"> on %s</span>', 'demierre-mecanique' ),
						array(
							'span' => array(
								'class' => array(),
							),
						)
					),
					wp_kses_post( get_the_title() )
				)
			);
			echo '</span>';
		}

		edit_post_link(
			sprintf(
				wp_kses(
					/* translators: %s: Name of current post. Only visible to screen readers */
					__( 'Edit <span class="screen-reader-text">%s</span>', 'demierre-mecanique' ),
					array(
						'span' => array(
							'class' => array(),
						),
					)
				),
				wp_kses_post( get_the_title() )
			),
			'<span class="edit-link">',
			'</span>'
		);
	}
endif;

if ( ! function_exists( 'demierre_mecanique_get_post_cta' ) ) :
	/**
	 * Retrieves the "En savoir plus" button text/link for a post, checking
	 * several possible meta key aliases.
	 *
	 * @param int $post_id Post ID.
	 * @return array{text: string, link: string}
	 */
	function demierre_mecanique_get_post_cta( $post_id ) {
		$text_keys = array( 'button_text', 'bouton_texte', 'cta_text', 'lien_texte' );
		$link_keys = array( 'button_link', 'bouton_lien', 'cta_link', 'lien_url' );

		$button_text = '';
		$button_link = '';

		foreach ( $text_keys as $key ) {
			$value = get_post_meta( $post_id, $key, true );
			if ( ! empty( $value ) ) {
				$button_text = $value;
				break;
			}
		}

		foreach ( $link_keys as $key ) {
			$value = get_post_meta( $post_id, $key, true );
			if ( ! empty( $value ) ) {
				$button_link = $value;
				break;
			}
		}

		return array(
			'text' => $button_text,
			'link' => $button_link,
		);
	}
endif;

if ( ! function_exists( 'demierre_mecanique_post_link_actions' ) ) :
	/**
	 * Displays the post title link and a copy-link button.
	 *
	 * @param string $heading_tag HTML heading tag.
	 */
	function demierre_mecanique_post_link_actions( $heading_tag = 'h2' ) {
		$allowed_heading_tags = array( 'h1', 'h2', 'h3', 'h4', 'p' );
		$heading_tag          = in_array( $heading_tag, $allowed_heading_tags, true ) ? $heading_tag : 'h2';
		$permalink            = get_permalink();
		$title                = get_the_title();
		$button_label         = __( 'Copier le lien de cet article', 'demierre-mecanique' );
		$copied_label         = __( 'Lien copie', 'demierre-mecanique' );
		?>
		<div class="post-link-actions">
			<<?php echo esc_attr( $heading_tag ); ?> class="entry-title post-link-actions__title">
				<a href="<?php echo esc_url( $permalink ); ?>" rel="bookmark"><?php echo esc_html( $title ); ?></a>
			</<?php echo esc_attr( $heading_tag ); ?>>
			<button
				type="button"
				class="post-link-actions__copy"
				data-copy-url="<?php echo esc_url( $permalink ); ?>"
				data-copy-success="<?php echo esc_attr( $copied_label ); ?>"
				aria-label="<?php echo esc_attr( $button_label ); ?>"
				title="<?php echo esc_attr( $button_label ); ?>"
			>
				<span aria-hidden="true" class="post-link-actions__icon">
					<svg viewBox="0 0 24 24" focusable="false">
						<path d="M15 1H6a2 2 0 0 0-2 2v12h2V3h9V1zm3 4H10a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2zm0 16H10V7h8v14z" />
					</svg>
				</span>
				<span class="screen-reader-text"><?php echo esc_html( $button_label ); ?></span>
			</button>
		</div>
		<?php
	}
endif;

if ( ! function_exists( 'demierre_mecanique_post_thumbnail' ) ) :
	/**
	 * Displays an optional post thumbnail.
	 *
	 * Wraps the post thumbnail in an anchor element on index views, or a div
	 * element when on single views.
	 */
	function demierre_mecanique_post_thumbnail() {
		if ( post_password_required() || is_attachment() || ! has_post_thumbnail() ) {
			return;
		}

		if ( is_singular() ) :
			?>

			<div class="post-thumbnail">
				<?php the_post_thumbnail(); ?>
			</div><!-- .post-thumbnail -->

		<?php else : ?>

			<a class="post-thumbnail" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
				<?php
					the_post_thumbnail(
						'post-thumbnail',
						array(
							'alt' => the_title_attribute(
								array(
									'echo' => false,
								)
							),
						)
					);
				?>
			</a>

			<?php
		endif; // End is_singular().
	}
endif;

if ( ! function_exists( 'wp_body_open' ) ) :
	/**
	 * Shim for sites older than 5.2.
	 *
	 * @link https://core.trac.wordpress.org/ticket/12563
	 */
	function wp_body_open() {
		do_action( 'wp_body_open' );
	}
endif;
