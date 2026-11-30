<?php

namespace Wikigods\LaravelKit\Features;

use Wikigods\LaravelKit\Feature;

class AdminFeature extends Feature
{
    public function configure(): void
    {
        $this->name('admin')
            ->description('Plantilla admin-lv con Bootstrap 5 y las librerías de interfaz')
            ->preselected()
            ->requiresNpm('admin-lv', '^2.0.5')
            ->requiresNpm('bootstrap', '^5.3.8')
            ->requiresNpm('@popperjs/core', '^2.11.8')
            ->requiresNpm('jquery', '^4.0.0')
            ->requiresNpm('@fortawesome/fontawesome-free', '^7.3.1')
            ->requiresNpm('sweetalert2', '^11.26.25')
            ->requiresNpm('toastr', '^2.1.4')
            ->requiresNpm('select2', '^4.1.0')
            ->requiresNpm('air-datepicker', '^3.6.0')
            ->requiresNpm('chart.js', '^4.6.1')
            ->requiresNpm('axios', '^1.21.0')
            ->requiresNpm('vue', '^3.5.44')
            ->requiresNpmDev('@vitejs/plugin-vue', '^6.0.10')
            ->requiresNpmDev('sass', '^1.106.1');
    }
}
