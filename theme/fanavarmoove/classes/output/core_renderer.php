<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// http://www.gnu.org/copyleft/gpl.html

namespace theme_fanavarmoove\output;

defined('MOODLE_INTERNAL') || die();

/**
 * Custom core renderer for theme_fanavarmoove.
 *
 * - Forces login to render using theme_fanavarmoove/login.
 * - Injects logo, copyright and cover image URL into template context.
 * - Maps ALL footer templates to theme_moove/footer so our override at
 *   theme/fanavarmoove/templates/theme_moove/footer.mustache is always used.
 * - Hides footer and end-of-body html on *login* page to avoid gaps/help icon.
 */
class core_renderer extends \theme_moove\output\core_renderer {

    /** Inject theme settings (logo/copyright/cover) into mustache context. */
    private function inject_custom_context(array &$ctx): void {
        $copyright = '';
        $loginlogo = '';
        $coverurl  = '';

        // Load our theme config.
        $cfg = \theme_config::load('fanavarmoove');

        // Text settings (cached).
        if (function_exists('theme_get_setting')) {
            try { $copyright = (string)\theme_get_setting('copyright_html', 'fanavarmoove'); } catch (\Throwable $e) {}
            if ($copyright === '') {
                try { $copyright = (string)\theme_get_setting('copyright', 'fanavarmoove'); } catch (\Throwable $e) {}
            }
            try { $loginlogo = (string)\theme_get_setting('login_logo_url', 'fanavarmoove'); } catch (\Throwable $e) {}
        }

        // Raw settings array fallback.
        if (!empty($cfg->settings)) {
            $s = (array)$cfg->settings;
            if ($loginlogo === '' && !empty($s['login_logo_url'])) { $loginlogo = (string)$s['login_logo_url']; }
            if ($copyright === '' && !empty($s['copyright_html']))  { $copyright = (string)$s['copyright_html']; }
            if ($copyright === '' && !empty($s['copyright']))       { $copyright = (string)$s['copyright']; }
        }

        // File areas in our theme.
        if (method_exists($cfg, 'setting_file_url')) {
            foreach ([['loginbgimage','loginbg'], ['loginbg','loginbg'], ['coverimage','coverimage']] as [$key,$fa]) {
                try { $u = $cfg->setting_file_url($key,$fa); if (!empty($u)) { $coverurl = $u; break; } } catch (\Throwable $e) {}
            }
            if ($loginlogo === '') {
                foreach ([['logo','logo'], ['brandlogo','brandlogo'], ['logomini','logomini']] as [$key,$fa]) {
                    try { $u = $cfg->setting_file_url($key,$fa); if (!empty($u)) { $loginlogo = $u; break; } } catch (\Throwable $e) {}
                }
            }
        }

        // Fall back to parent (moove) for cover/logo/copyright if needed.
        try {
            $moove = \theme_config::load('moove');

            if ($coverurl === '' && method_exists($moove,'setting_file_url')) {
                foreach ([['loginbgimage','loginbg'], ['loginbg','loginbg'], ['coverimage','coverimage']] as [$key,$fa]) {
                    $u = $moove->setting_file_url($key,$fa); if (!empty($u)) { $coverurl = $u; break; }
                }
            }
            if ($loginlogo === '' && method_exists($moove,'setting_file_url')) {
                foreach ([['logo','logo'], ['brandlogo','brandlogo'], ['logomini','logomini']] as [$key,$fa]) {
                    $u = $moove->setting_file_url($key,$fa); if (!empty($u)) { $loginlogo = $u; break; }
                }
            }
            if ($copyright === '' && !empty($moove->settings)) {
                $ms = (array)$moove->settings;
                if (!empty($ms['copyright']))   { $copyright = (string)$ms['copyright']; }
                elseif (!empty($ms['footnote'])){ $copyright = (string)$ms['footnote']; }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // FINAL hard fallback for cover image (requested).
        if ($coverurl === '') {
            $coverurl = '/theme/fanavarmoove/style/banner3.jpg';
        }

        $ctx['customcopyright'] = $copyright;
        $ctx['loginlogourl']    = $loginlogo;
        $ctx['coverimageurl']   = $coverurl;
    }

    /** Normalize context values recursively for mustache. */
    private function normalize_context(&$value): void {
        if ($value instanceof \moodle_url) { $value = $value->out(false); return; }
        if ($value instanceof \renderable && method_exists($value,'export_for_template')) {
            try { $value = $value->export_for_template($this); } catch (\Throwable $e) {}
        }
        if ($value instanceof \stdClass) { $value = (array)$value; }
        if (is_array($value)) { foreach ($value as &$v) { $this->normalize_context($v); } }
    }

    /** Always render login using our template. */
    public function render_login(\core_auth\output\login $login): string {
        try { $ctx = $login->export_for_template($this); } catch (\Throwable $e) { $ctx = []; }
        if (!is_array($ctx)) { $ctx = (array)$ctx; }
        $this->inject_custom_context($ctx);
        $this->normalize_context($ctx);
        return $this->render_from_template('theme_fanavarmoove/login', $ctx);
    }

    /**
     * Map login + footer templates so our overrides are guaranteed to be used.
     *
     * - Any login template -> theme_fanavarmoove/login
     * - Any footer template -> theme_moove/footer (so our file at
     *   theme/fanavarmoove/templates/theme_moove/footer.mustache is used)
     */
    public function render_from_template($templatename, $context) {
        if (!is_array($context)) { $context = (array)$context; }
        $this->inject_custom_context($context);
        $this->normalize_context($context);

        // Map logins.
        if ($templatename === 'core/login'
            || $templatename === 'theme_moove/login'
            || $templatename === 'theme_boost/login') {
            $templatename = 'theme_fanavarmoove/login';
        }

        // Map all footers to Moove footer (ours will override it by path).
        if ($templatename === 'core/footer'
            || $templatename === 'theme_boost/footer'
            || $templatename === 'theme_moove/footer') {
            $templatename = 'theme_moove/footer';
        }

        return parent::render_from_template($templatename, $context);
    }

    /** Hide standard footer on login page (avoid gap/help icon). */
    public function standard_footer_html(): string {
        if ($this->page && $this->page->pagelayout === 'login') {
            return '';
        }
        return parent::standard_footer_html();
    }

    /** Hide end-of-body html on login page. */
    public function standard_end_of_body_html(): string {
        if ($this->page && $this->page->pagelayout === 'login') {
            return '';
        }
        return parent::standard_end_of_body_html();
    }
}
