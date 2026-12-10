<?php
/**
 * Machines espaces verts : taxonomies "Marque" et "Type de machine"
 * + shortcode [demierre_machines_filtres] (grille de produits filtrable).
 *
 * @package Demierre_mecanique
 */

/**
 * Taxonomies Marque et Type de machine pour les produits.
 * Non publiques (pas d'archive) : elles servent uniquement au classement et aux filtres.
 */
function demierre_mecanique_register_machines_taxonomies() {
	$common = array(
		'hierarchical'       => true, // Cases à cocher dans l'éditeur.
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'show_admin_column'  => true,
		'show_in_quick_edit' => true,
		'query_var'          => false,
		'rewrite'            => false,
	);

	register_taxonomy(
		'marque',
		'produits',
		array_merge(
			$common,
			array(
				'labels' => array(
					'name'          => __( 'Marques', 'demierre-mecanique' ),
					'singular_name' => __( 'Marque', 'demierre-mecanique' ),
					'menu_name'     => __( 'Marques', 'demierre-mecanique' ),
					'all_items'     => __( 'Toutes les marques', 'demierre-mecanique' ),
					'add_new_item'  => __( 'Ajouter une marque', 'demierre-mecanique' ),
					'edit_item'     => __( 'Modifier la marque', 'demierre-mecanique' ),
					'search_items'  => __( 'Rechercher une marque', 'demierre-mecanique' ),
					'not_found'     => __( 'Aucune marque', 'demierre-mecanique' ),
				),
			)
		)
	);

	register_taxonomy(
		'type-machine',
		'produits',
		array_merge(
			$common,
			array(
				'labels' => array(
					'name'          => __( 'Types de machine', 'demierre-mecanique' ),
					'singular_name' => __( 'Type de machine', 'demierre-mecanique' ),
					'menu_name'     => __( 'Types de machine', 'demierre-mecanique' ),
					'all_items'     => __( 'Tous les types', 'demierre-mecanique' ),
					'add_new_item'  => __( 'Ajouter un type', 'demierre-mecanique' ),
					'edit_item'     => __( 'Modifier le type', 'demierre-mecanique' ),
					'search_items'  => __( 'Rechercher un type', 'demierre-mecanique' ),
					'not_found'     => __( 'Aucun type', 'demierre-mecanique' ),
				),
			)
		)
	);
}
add_action( 'init', 'demierre_mecanique_register_machines_taxonomies' );

/**
 * Charge le CSS/JS des filtres uniquement sur les pages qui utilisent le shortcode.
 */
function demierre_mecanique_machines_filtres_assets() {
	$dir = get_template_directory();
	$uri = get_template_directory_uri();

	wp_register_style(
		'demierre-machines-filtres',
		$uri . '/css/machines-filtres.css',
		array( 'demierre-mecanique-style' ),
		(string) filemtime( $dir . '/css/machines-filtres.css' )
	);
	wp_register_script(
		'demierre-machines-filtres',
		$uri . '/js/machines-filtres.js',
		array(),
		(string) filemtime( $dir . '/js/machines-filtres.js' ),
		true
	);

	$post = get_queried_object();
	if ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'demierre_machines_filtres' ) ) {
		wp_enqueue_style( 'demierre-machines-filtres' );
		wp_enqueue_script( 'demierre-machines-filtres' );
	}
}
add_action( 'wp_enqueue_scripts', 'demierre_mecanique_machines_filtres_assets' );

/**
 * Extrait le premier prix "CHF ..." du contenu d'un produit.
 *
 * @param string $content Contenu brut du produit.
 * @return string Prix lisible, ou chaîne vide.
 */
function demierre_mecanique_extract_price( $content ) {
	$text = html_entity_decode( wp_strip_all_tags( $content ), ENT_QUOTES, 'UTF-8' );
	// Garde une unité éventuelle ("CHF 40 / jour") pour ne pas confondre location et vente.
	if ( preg_match( "/CHF\s*[0-9][0-9'’ .,]*(?:-|–)?(?:\s*\/\s*\p{L}+)?/u", $text, $m ) ) {
		return trim( preg_replace( '/\s+/u', ' ', $m[0] ) );
	}
	return '';
}

/**
 * Boutons d'un groupe de filtres.
 *
 * @param string    $group  Clé du groupe (marque|type).
 * @param string    $label  Libellé du groupe.
 * @param string    $all    Libellé du bouton "tous".
 * @param WP_Term[] $terms  Termes à proposer.
 */
function demierre_mecanique_render_filter_group( $group, $label, $all, $terms ) {
	if ( empty( $terms ) ) {
		return;
	}
	$label_id = 'machines-filtre-' . $group;
	?>
	<div class="machines-filters__group" role="group" aria-labelledby="<?php echo esc_attr( $label_id ); ?>" data-filter-group="<?php echo esc_attr( $group ); ?>">
		<span class="machines-filters__label" id="<?php echo esc_attr( $label_id ); ?>"><?php echo esc_html( $label ); ?></span>
		<div class="machines-filters__chips">
			<button type="button" class="machines-chip" data-value="" aria-pressed="true"><?php echo esc_html( $all ); ?></button>
			<?php foreach ( $terms as $term ) : ?>
				<button type="button" class="machines-chip" data-value="<?php echo esc_attr( $term->slug ); ?>" aria-pressed="false">
					<?php echo esc_html( $term->name ); ?>
				</button>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Shortcode [demierre_machines_filtres]
 *
 * Affiche tous les produits publiés qui ont au moins un "Type de machine",
 * avec des filtres par marque et par type.
 *
 * @return string
 */
function demierre_mecanique_machines_filtres_shortcode() {
	$q = new WP_Query(
		array(
			'post_type'      => 'produits',
			'post_status'    => 'publish',
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
			'tax_query'      => array(
				array(
					'taxonomy' => 'type-machine',
					'operator' => 'EXISTS',
				),
			),
		)
	);

	if ( ! $q->have_posts() ) {
		return '';
	}

	// Ne proposer que les marques/types réellement présents dans la grille.
	$marques = array();
	$types   = array();
	$cards   = array();

	while ( $q->have_posts() ) {
		$q->the_post();
		$post_marques = get_the_terms( get_the_ID(), 'marque' );
		$post_types   = get_the_terms( get_the_ID(), 'type-machine' );
		$post_marques = is_array( $post_marques ) ? $post_marques : array();
		$post_types   = is_array( $post_types ) ? $post_types : array();

		foreach ( $post_marques as $t ) {
			$marques[ $t->slug ] = $t;
		}
		foreach ( $post_types as $t ) {
			$types[ $t->slug ] = $t;
		}

		$cards[] = array(
			'id'      => get_the_ID(),
			'title'   => get_the_title(),
			'link'    => get_permalink(),
			'thumb'   => get_the_post_thumbnail( get_the_ID(), 'medium_large', array( 'loading' => 'lazy' ) ),
			'price'   => demierre_mecanique_extract_price( get_the_content() ),
			'marques' => $post_marques,
			'types'   => $post_types,
		);
	}
	wp_reset_postdata();

	$by_name = static function ( $a, $b ) {
		return strcasecmp( remove_accents( $a->name ), remove_accents( $b->name ) );
	};
	uasort( $marques, $by_name );
	uasort( $types, $by_name );

	ob_start();
	?>
	<section class="machines-filtres" data-machines-filtres>
		<div class="machines-filters">
			<?php
			demierre_mecanique_render_filter_group( 'marque', __( 'Marque', 'demierre-mecanique' ), __( 'Toutes', 'demierre-mecanique' ), $marques );
			demierre_mecanique_render_filter_group( 'type', __( 'Type de machine', 'demierre-mecanique' ), __( 'Tous', 'demierre-mecanique' ), $types );
			?>
			<p class="machines-filters__count" aria-live="polite" data-filter-count>
				<?php
				/* translators: %d: nombre de machines */
				echo esc_html( sprintf( _n( '%d machine', '%d machines', count( $cards ), 'demierre-mecanique' ), count( $cards ) ) );
				?>
			</p>
		</div>

		<div class="home-cards-grid home-cards-grid--3 machines-grid">
			<?php foreach ( $cards as $card ) : ?>
				<?php
				$marque_slugs = wp_list_pluck( $card['marques'], 'slug' );
				$type_slugs   = wp_list_pluck( $card['types'], 'slug' );
				$meta         = array_merge( wp_list_pluck( $card['marques'], 'name' ), wp_list_pluck( $card['types'], 'name' ) );
				?>
				<article class="home-card home-card--left machines-card"
					data-marque="<?php echo esc_attr( implode( ' ', $marque_slugs ) ); ?>"
					data-type="<?php echo esc_attr( implode( ' ', $type_slugs ) ); ?>">
					<a class="home-card-image machines-card__image<?php echo $card['thumb'] ? '' : ' machines-card__image--empty'; ?>" href="<?php echo esc_url( $card['link'] ); ?>" tabindex="-1" aria-hidden="true">
						<?php
						if ( $card['thumb'] ) {
							echo $card['thumb']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						} else {
							echo '<span>' . esc_html__( 'Photo à venir', 'demierre-mecanique' ) . '</span>';
						}
						?>
					</a>
					<div class="home-card-content">
						<?php if ( $meta ) : ?>
							<p class="machines-card__meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p>
						<?php endif; ?>
						<h3 class="home-card-title">
							<a href="<?php echo esc_url( $card['link'] ); ?>"><?php echo esc_html( $card['title'] ); ?></a>
						</h3>
						<?php if ( $card['price'] ) : ?>
							<p class="machines-card__price"><?php echo esc_html( $card['price'] ); ?></p>
						<?php endif; ?>
						<a class="btn-default home-card-button" href="<?php echo esc_url( $card['link'] ); ?>">
							<?php esc_html_e( 'Voir le produit', 'demierre-mecanique' ); ?>
						</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>

		<p class="machines-empty" data-filter-empty hidden>
			<?php esc_html_e( 'Aucune machine ne correspond à ces filtres.', 'demierre-mecanique' ); ?>
			<button type="button" class="machines-empty__reset" data-filter-reset><?php esc_html_e( 'Afficher toutes les machines', 'demierre-mecanique' ); ?></button>
		</p>
	</section>
	<?php
	return ob_get_clean();
}
add_shortcode( 'demierre_machines_filtres', 'demierre_mecanique_machines_filtres_shortcode' );
