<?php

use Elementor\Icons_Manager;

if (! defined('ABSPATH')) {
    exit;
}

trait Testimonial_Marquee_Helper_Methods
{

    /**
     * Ensure we always have at least 8 testimonials by duplicating.
     */
    private function prepare_testimonials(array $testimonials): array
    {
        $required = 8;
		$count    = count($testimonials);
        
		if ( $count > 0 && $count < $required ) {
			$original = $testimonials;
			// Duplicate full batches until we have at least $required
			while ( count( $testimonials ) < $required ) {
				foreach ( $original as $testimonial ) {
					$dup = $testimonial;
					$dup['_is_dup'] = true;
					$testimonials[] = $dup;
				}
			}
		}
        return $testimonials;
    }

    /**
     * Renders the testimonial rating.
     *
     * This function outputs the rating stars, including full, half, and empty stars based on the rating value.
     *
     * @param array $testimonial The testimonial data, including the rating and rating counter.
     */
    protected function render_ratings($testimonial)
    {
?>
        <div class="deensimc-tes-ratings deensimc-testimonial-ratings">
            <div class="deensimc-tes-star-icon fs-6">
                <?php
                $deensimc_rating = $testimonial['deensimc_testimonial_rating_num'];
                $deensimc_full_stars = floor($deensimc_rating);
                $deensimc_half_star = $deensimc_rating - $deensimc_full_stars;

                // Render full stars
                for ($k = 0; $k < $deensimc_full_stars; $k++) { ?>
                    <span class="deensimc-tes-icons"><i class="fa fa-star"></i></span>
                <?php }

                // Render half star
                if ($deensimc_half_star >= 0.5) { ?>
                    <span class="deensimc-tes-icons-half"><i class="fa fa-star"></i></span>
                <?php }

                // Render remaining empty stars
                for ($j = 0; $j < 5 - ceil($testimonial['deensimc_testimonial_rating_num']); $j++) { ?>
                    <span class="deensimc-tes-icons-none"><i class="fa fa-star"></i></span>
                <?php } ?>
                <?php
                if ('yes' === $testimonial['deensimc_testimonial_rating_in_text']) {
                ?>
                    <small class="deensimc-tes-review-text">
                        <?php echo esc_html__('(', 'marquee-addons-for-elementor') . esc_html($deensimc_rating) . esc_html__(')', 'marquee-addons-for-elementor'); ?>
                    </small>
                <?php
                }
                ?>
            </div>
        </div>
    <?php
    }

    /**
     * Pattern matching a single word for counting and truncation.
     * CJK characters count individually; other scripts count as word runs.
     * Combining marks (\p{M}) are included so scripts such as Devanagari,
     * Thai, and Arabic diacritics stay attached to their base letters.
     *
     * @return string
     */
    private function deensimc_word_pattern()
    {
        return '[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]|[\p{L}\p{N}\p{M}]+(?:[\'\x{2019}\-][\p{L}\p{N}\p{M}]+)*';
    }

    /**
     * Count words in testimonial content with multibyte/multilingual support.
     *
     * @param string $html Testimonial content.
     * @return int
     */
    private function deensimc_count_words($html)
    {
        $plain = html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $count = preg_match_all('/' . $this->deensimc_word_pattern() . '/u', $plain);

        return false === $count ? 0 : $count;
    }

    /**
     * Truncate testimonial HTML to a number of words while preserving allowed inline tags.
     *
     * @param string $html  Testimonial content.
     * @param int    $limit Maximum number of words.
     * @param string $more  Suffix appended when content is truncated.
     * @return string
     */
    private function deensimc_truncate_html_words($html, $limit, $more = '...')
    {
        $limit = absint($limit);
        $allowed_tags = [
            'strong' => [],
            'em'     => [],
            'br'     => [],
        ];
        $safe_html = wp_kses($html, $allowed_tags);

        if ($limit <= 0) {
            return $safe_html;
        }

        $tokens = preg_split('/(<[^>]*>)/', $safe_html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (false === $tokens) {
            return $safe_html;
        }

        $pattern     = $this->deensimc_word_pattern();
        $token_regex = '/' . $pattern . '|\s+|[^\s]/u';
        $word_regex  = '/^(?:' . $pattern . ')$/u';

        $output     = '';
        $open_tags  = [];
        $word_count = 0;
        $truncated  = false;

        foreach ($tokens as $token) {
            if ('' !== $token && '<' === $token[0]) {
                if ($truncated) {
                    continue;
                }

                if (preg_match('/^<\s*\/\s*([a-z0-9]+)/i', $token, $matches)) {
                    $tag   = strtolower($matches[1]);
                    $index = false;
                    for ($i = count($open_tags) - 1; $i >= 0; $i--) {
                        if ($open_tags[$i] === $tag) {
                            $index = $i;
                            break;
                        }
                    }
                    if (false !== $index) {
                        while (count($open_tags) > $index) {
                            $output .= '</' . array_pop($open_tags) . '>';
                        }
                    }
                } elseif (preg_match('/^<\s*([a-z0-9]+)/i', $token, $matches)) {
                    $tag = strtolower($matches[1]);
                    if (isset($allowed_tags[$tag])) {
                        if ('br' === $tag) {
                            $output .= '<br>';
                        } else {
                            $open_tags[] = $tag;
                            $output .= '<' . $tag . '>';
                        }
                    }
                }
                continue;
            }

            $decoded = html_entity_decode($token, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (!preg_match_all($token_regex, $decoded, $matches)) {
                continue;
            }

            foreach ($matches[0] as $piece) {
                $is_word = (bool) preg_match($word_regex, $piece);

                if ($is_word && $word_count >= $limit) {
                    $truncated = true;
                    break;
                }

                if ($is_word) {
                    $word_count++;
                }

                $output .= esc_html($piece);
            }

            if ($truncated) {
                break;
            }
        }

        if (! $truncated) {
            return $safe_html;
        }

        $output = rtrim($output);
        while (! empty($open_tags)) {
            $output .= '</' . array_pop($open_tags) . '>';
        }

        return $output . $more;
    }

    /**
     * Render a single testimonial item.
     */
    private function render_single_testimonial(
        $settings,
        $testimonial,
        $visible_word_length,
        $fold_text,
        $unfold_text,
        $is_cloned
    ) {
        $testimonial_text = $testimonial['deensimc_testimonial_content'] ?? '';
        $author_image_url = empty($testimonial['deensimc_testimonial_image']['url']) ? 'no-image' : '';
        $is_dup           = $is_cloned || !empty($testimonial['_is_dup']);
        $visible_word_length = absint($visible_word_length);

        $allowed_tags = [
            'strong' => [],
            'em'     => [],
            'br'     => [],
        ];

        $full_text      = wp_kses($testimonial_text, $allowed_tags);
        $word_count     = $this->deensimc_count_words($full_text);
        $is_truncatable = $visible_word_length > 0 && $word_count > $visible_word_length;
        $truncated_text = $is_truncatable
            ? $this->deensimc_truncate_html_words($full_text, $visible_word_length)
            : $full_text;

    ?>
        <li class="deensimc-tes-item deensimc-tes-wrapper elementor-repeater-item-<?php echo esc_attr( $testimonial['_id'] ?? '' ); ?>"
            aria-hidden="<?php echo esc_attr($is_dup ? 'true' : 'false') ?>">
            <figure class="deensimc-tes-main">

                <?php if (!empty($testimonial_text)) : ?>
                    <blockquote class="deensimc-tes-text ">
                        <div class="contents-wrapper"
                            data-visible-length="<?php echo esc_attr($visible_word_length) ?>"
                            data-limit-by="words"
                            <?php if ($is_truncatable) : ?>
                                data-full-text="<?php echo esc_attr($full_text); ?>"
                            <?php endif; ?>>

                            <?php if (! empty($settings['deensimc_testimonial_quote_left_icon']['value'])) : ?>
                                <span class="quote-left"><?php Icons_Manager::render_icon($settings['deensimc_testimonial_quote_left_icon'], ['aria-hidden' => 'true']); ?></span>
                            <?php endif; ?>

                            <span class="deensimc-contents"><?php echo $truncated_text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized via wp_kses() above. ?></span>

                            <?php if ($is_truncatable) : ?>
                                <button type="button" class="deensimc-toggle" aria-expanded="false" <?php if ($is_dup): ?>
                                    tabindex="-1" aria-hidden="true"
                                    <?php endif; ?>>
                                    <span class="fold-text"><?php echo esc_html($fold_text); ?></span>
                                    <span class="unfold-text"><?php echo esc_html($unfold_text); ?></span>
                                </button>
                            <?php endif; ?>

                            <?php if (! empty($settings['deensimc_testimonial_quote_right_icon']['value'])) : ?>
                                <span class="quote-right">
                                    <?php Icons_Manager::render_icon($settings['deensimc_testimonial_quote_right_icon'], ['aria-hidden' => 'true']);
                                    ?>
                                </span>
                            <?php endif; ?>

                        </div>
                        <div class="deensimc-tes-bg-overlay"></div>
                    </blockquote>
                <?php endif; ?>

                <?php $this->render_author_section($testimonial, $author_image_url); ?>

            </figure>
        </li>
    <?php
    }

    /**
     * Render author image, name, title, and ratings.
     */
    private function render_author_section($testimonial, $author_image_url)
    {
    ?>
        <div class="deensimc-tes-author <?php echo esc_attr($author_image_url); ?>">
            <?php if (!empty($testimonial['deensimc_testimonial_image']['url'])) : ?>
                <img src="<?php echo esc_url($testimonial['deensimc_testimonial_image']['url']); ?>"
                    alt="<?php esc_attr_e('Author image', 'marquee-addons-for-elementor'); ?>" />
            <?php endif; ?>
            <?php if (!empty($testimonial['deensimc_testimonial_name']) || !empty($testimonial['deensimc_testimonial_title'])) : ?>
                <h5 class="deensimc-tes-heading">
                    <?php if (!empty($testimonial['deensimc_testimonial_name'])) : ?>
                        <span class="deensimc-tes-name">
                            <?php echo esc_html($testimonial['deensimc_testimonial_name']); ?>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($testimonial['deensimc_testimonial_title'])) : ?>
                        <span class="deensimc-tes-title">
                            <?php echo esc_html($testimonial['deensimc_testimonial_title']); ?>
                        </span>
                    <?php endif; ?>
                </h5>
            <?php endif; ?>
            <?php
            if (
                isset($testimonial['deensimc_testimonial_show_rating']) &&
                $testimonial['deensimc_testimonial_show_rating'] === 'yes' &&
                !empty($testimonial['deensimc_testimonial_rating_num'])
            ) {
                $this->render_ratings($testimonial);
            }
            ?>
        </div>
<?php
    }


    protected function render_testimonial(
        $settings,
        $is_cloned
    ) {
        $testimonials = $this->prepare_testimonials($settings['deensimc_repeater_testimonial_main'] ?? []);
        $visible_word_length = absint($settings['deensimc_tesimonial_excerpt_length'] ?? 10);
        $fold_text           = $settings['deensimc_tesimonial_excerpt_title'] ?? __('Show more', 'marquee-addons-for-elementor');
        $unfold_text         = $settings['deensimc_tesimonial_excerpt_title_less'] ?? __('Show less', 'marquee-addons-for-elementor');

        foreach ($testimonials as $testimonial) {
            $this->render_single_testimonial(
                $settings,
                $testimonial,
                $visible_word_length,
                $fold_text,
                $unfold_text,
                $is_cloned
            );
        }
    }
}
