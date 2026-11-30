<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

/**
 * The admin panel with AdminLV: resources/sass/app.scss and resources/js/app.js
 * of the frontend base become the ones of the panel.
 */
class AdminFeature extends Feature
{
    public function configure(): void
    {
        $this->name('admin')
            ->description('Panel admin con AdminLV, jQuery, Select2, SweetAlert2, Toastr y AirDatepicker')
            ->preselected()
            ->requiresNpmDev('admin-lv', '^2.0.5')
            ->requiresNpmDev('jquery', '^4.0.0')
            ->requiresNpmDev('select2', '^4.1.0')
            ->requiresNpmDev('sweetalert2', '^11.26.25')
            ->requiresNpmDev('toastr', '^2.1.4')
            ->requiresNpmDev('air-datepicker', '^3.6.0')
            ->requiresNpmDev('chart.js', '^4.6.1')
            ->replacesInFile('resources/sass/app.scss', [
                "// Bootstrap\n@import 'bootstrap/scss/bootstrap';" => self::STYLES,
            ])
            ->appendsToFile('resources/js/bootstrap.js', self::SCRIPTS);
    }

    /** AdminLV already brings Bootstrap compiled: the brand is applied with its CSS variables. */
    private const string STYLES = <<<'SCSS'
        // AdminLV (it brings Bootstrap)
        @import 'admin-lv/dist/css/adminlv.min.css';
        @import 'admin-lv/plugins/icheck-bootstrap/icheck-bootstrap.min.css';
        @import 'admin-lv/plugins/select2/css/select2.min.css';
        @import 'admin-lv/plugins/select2-theme-bootstrap5/select2-bootstrap.min.css';
        @import 'admin-lv/plugins/sweetalert2/sweetalert2.min.css';
        @import 'air-datepicker/air-datepicker.css';
        @import 'toastr/build/toastr.min.css';

        :root {
            --bs-body-font-family: #{inspect($font-family-sans-serif)};
            --bs-body-color: #{$text-color};
            --bs-secondary-color: #{$text-muted};
            --bs-link-color: #{$brand};
            --bs-link-color-rgb: #{red($brand)}, #{green($brand)}, #{blue($brand)};
            --bs-link-hover-color: #{$brand-dark};
            --bs-link-hover-color-rgb: #{red($brand-dark)}, #{green($brand-dark)}, #{blue($brand-dark)};
        }
        SCSS;

    private const string SCRIPTS = <<<'JS'
        // Admin panel
        import $ from 'jquery';
        window.$ = window.jQuery = $;

        import 'admin-lv';

        // The ⋮ menus float over the page: inside a .table-responsive they are not cut by its scroll.
        bootstrap.Dropdown.Default.popperConfig = (config) => ({ ...config, strategy: 'fixed' });

        import Swal from 'sweetalert2';
        window.Swal = Swal;

        import toastr from 'toastr';
        window.toastr = toastr;

        import select2 from 'select2';
        select2($);

        window.select2 = function (inputId, options = {}) {
            const element = document.getElementById(inputId);

            if (! element || element.tagName !== 'SELECT') {
                return;
            }

            const $element = $(`#${inputId}`);

            if ($element.data('select2')) {
                $element.select2('destroy');
            }

            return $element.select2({
                theme: 'bootstrap',
                width: '100%',
                placeholder: element.dataset.placeholder ?? element.querySelector('option[value=""]')?.textContent.trim() ?? '',
                allowClear: ! element.multiple,
                ...options,
            });
        };

        import AirDatepicker from 'air-datepicker';
        import localeEn from 'air-datepicker/locale/en';
        import localeEs from 'air-datepicker/locale/es';
        window.AirDatepicker = AirDatepicker;
        window.AirDatepickerLocales = { en: localeEn.default ?? localeEn, es: localeEs.default ?? localeEs };

        // A form marked data-submit-once turns its buttons into loaders on submit, so it is sent only once.
        document.addEventListener('submit', (event) => {
            if (! event.target.matches('form[data-submit-once]')) {
                return;
            }

            event.target.querySelectorAll('[type=submit]').forEach((button) => {
                button.disabled = true;
                button.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>');
            });
        });
        JS;
}
