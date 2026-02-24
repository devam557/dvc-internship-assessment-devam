<?php
/**
 * Plugin Name: DVC Testimonials Manager
 * Description: A complete testimonials management system.
 * Version: 1.0
 * Author: Your Name
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// Part A: Register Custom Post Type
function dvc_register_testimonials_cpt() {
    $labels = array(
        'name'                  => _x( 'Testimonials', 'Post type general name', 'textdomain' ),
        'singular_name'         => _x( 'Testimonial', 'Post type singular name', 'textdomain' ),
        'menu_name'             => _x( 'Testimonials', 'Admin Menu text', 'textdomain' ),
        'add_new'               => __( 'Add New', 'textdomain' ),
        'add_new_item'          => __( 'Add New Testimonial', 'textdomain' ),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => array( 'slug' => 'testimonial' ),
        'capability_type'    => 'post',
        'has_archive'        => true,
        'hierarchical'       => false,
        'menu_position'      => 20,
        'menu_icon'          => 'dashicons-format-quote', // Custom menu icon
        'show_in_rest'       => true, // Gutenberg support
        'supports'           => array( 'title', 'editor', 'thumbnail' ),
    );

    register_post_type( 'testimonials', $args );
}
add_action( 'init', 'dvc_register_testimonials_cpt' );

// Part B: Custom Fields Meta Box
function dvc_add_testimonial_meta_boxes() {
    add_meta_box(
        'dvc_testimonial_details',
        __( 'Testimonial Details', 'textdomain' ),
        'dvc_testimonial_meta_box_callback',
        'testimonials',
        'normal',
        'high'
    );
}
add_action( 'add_meta_boxes', 'dvc_add_testimonial_meta_boxes' );

function dvc_testimonial_meta_box_callback( $post ) {
    wp_nonce_field( 'dvc_save_testimonial_data', 'dvc_testimonial_meta_box_nonce' );

    $client_name = get_post_meta( $post->ID, '_dvc_client_name', true );
    $client_position = get_post_meta( $post->ID, '_dvc_client_position', true );
    $client_company = get_post_meta( $post->ID, '_dvc_company_name', true );
    $rating = get_post_meta( $post->ID, '_dvc_rating', true );

    ?>
    <p>
        <label for="dvc_client_name"><strong><?php _e( 'Client Name (Required)', 'textdomain' ); ?></strong></label><br>
        <input type="text" id="dvc_client_name" name="dvc_client_name" value="<?php echo esc_attr( $client_name ); ?>" style="width:100%;" required />
    </p>
    <p>
        <label for="dvc_client_position"><strong><?php _e( 'Client Position/Title', 'textdomain' ); ?></strong></label><br>
        <input type="text" id="dvc_client_position" name="dvc_client_position" value="<?php echo esc_attr( $client_position ); ?>" style="width:100%;" />
    </p>
    <p>
        <label for="dvc_company_name"><strong><?php _e( 'Company Name', 'textdomain' ); ?></strong></label><br>
        <input type="text" id="dvc_company_name" name="dvc_company_name" value="<?php echo esc_attr( $client_company ); ?>" style="width:100%;" />
    </p>
    <p>
        <label for="dvc_rating"><strong><?php _e( 'Rating', 'textdomain' ); ?></strong></label><br>
        <select id="dvc_rating" name="dvc_rating">
            <?php for($i=1; $i<=5; $i++): ?>
                <option value="<?php echo $i; ?>" <?php selected( $rating, $i ); ?>><?php echo $i; ?> Star(s)</option>
            <?php endfor; ?>
        </select>
    </p>
    <?php
}

function dvc_save_testimonial_meta( $post_id ) {
    if ( ! isset( $_POST['dvc_testimonial_meta_box_nonce'] ) ) return;
    if ( ! wp_verify_nonce( $_POST['dvc_testimonial_meta_box_nonce'], 'dvc_save_testimonial_data' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    if ( isset( $_POST['dvc_client_name'] ) ) {
        update_post_meta( $post_id, '_dvc_client_name', sanitize_text_field( $_POST['dvc_client_name'] ) );
    }
    if ( isset( $_POST['dvc_client_position'] ) ) {
        update_post_meta( $post_id, '_dvc_client_position', sanitize_text_field( $_POST['dvc_client_position'] ) );
    }
    if ( isset( $_POST['dvc_company_name'] ) ) {
        update_post_meta( $post_id, '_dvc_company_name', sanitize_text_field( $_POST['dvc_company_name'] ) );
    }
    if ( isset( $_POST['dvc_rating'] ) ) {
        update_post_meta( $post_id, '_dvc_rating', absint( $_POST['dvc_rating'] ) );
    }
}
add_action( 'save_post', 'dvc_save_testimonial_meta' );

// Part C & D: Frontend Display & Shortcode Parameters
function dvc_testimonials_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'count'   => -1,
        'orderby' => 'date',
        'order'   => 'DESC',
    ), $atts, 'testimonials' );

    $args = array(
        'post_type'      => 'testimonials',
        'posts_per_page' => intval( $atts['count'] ),
        'orderby'        => sanitize_text_field( $atts['orderby'] ),
        'order'          => sanitize_text_field( $atts['order'] ),
    );

    $query = new WP_Query( $args );
    if ( ! $query->have_posts() ) return '<p>No testimonials found.</p>';

    ob_start();
    // Inline basic styling & JS for slider functionality 
    ?>
    <style>
        .dvc-slider-wrapper { position: relative; max-width: 800px; margin: auto; overflow: hidden; text-align: center; font-family: sans-serif; }
        .dvc-slides { display: flex; transition: transform 0.4s ease-in-out; }
        .dvc-slide { min-width: 100%; box-sizing: border-box; padding: 20px; }
        .dvc-client-photo img { width: 80px; height: 80px; border-radius: 50%; object-fit: cover; }
        .dvc-rating { color: #f59e0b; font-size: 1.2rem; margin: 10px 0; }
        .dvc-nav { margin-top: 15px; }
        .dvc-nav button { cursor: pointer; padding: 8px 16px; border: none; background: #333; color: #fff; border-radius: 4px; }
    </style>

    <div class="dvc-slider-wrapper" id="dvc-testimonial-slider">
        <div class="dvc-slides" id="dvc-slides">
            <?php while ( $query->have_posts() ) : $query->the_post(); 
                $post_id = get_the_ID();
                $name = get_post_meta( $post_id, '_dvc_client_name', true );
                $position = get_post_meta( $post_id, '_dvc_client_position', true );
                $company = get_post_meta( $post_id, '_dvc_company_name', true );
                $rating = get_post_meta( $post_id, '_dvc_rating', true ) ?: 5;
            ?>
            <div class="dvc-slide">
                <?php if ( has_post_thumbnail() ) : ?>
                    <div class="dvc-client-photo"><?php the_post_thumbnail('thumbnail'); ?></div>
                <?php endif; ?>
                <div class="dvc-rating"><?php echo str_repeat('★', $rating) . str_repeat('☆', 5 - $rating); ?></div>
                <div class="dvc-testimonial-text"><?php the_content(); ?></div>
                <div class="dvc-client-meta">
                    <strong><?php echo esc_html( $name ); ?></strong><br>
                    <small><?php echo esc_html( $position ); ?><?php echo $company ? ' at ' . esc_html( $company ) : ''; ?></small>
                </div>
            </div>
            <?php endline; endwhile; wp_reset_postdata(); ?>
        </div>
        <div class="dvc-nav">
            <button onclick="dvcMoveSlide(-1)">Previous</button>
            <button onclick="dvcMoveSlide(1)">Next</button>
        </div>
    </div>

    <script>
        let dvcCurrentIndex = 0;
        function dvcMoveSlide(step) {
            const slides = document.getElementById('dvc-slides');
            const totalSlides = slides.children.length;
            dvcCurrentIndex = (dvcCurrentIndex + step + totalSlides) % totalSlides;
            slides.style.transform = `translateX(-${dvcCurrentIndex * 100}%)`;
        }
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode( 'testimonials', 'dvc_testimonials_shortcode' );