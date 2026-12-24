<?php

namespace Amplify\System\Backend\Seeders\Settings;

use Amplify\System\Backend\Models\SystemConfiguration;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class GoogleApiSettingSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        foreach ($this->data() as $datum) {
            $datum['name'] = 'google';
            SystemConfiguration::seed($datum);
        }
    }

    private function data()
    {
        return [
            [
                'option' => 'google_map_api_key',
                'value' => null,
                'type' => 'string',
                'field' => [
                    'name' => 'value',
                    'type' => 'text',
                    'label' => 'Google Map API Key',
                ],
            ],
            [
                'option' => 'google_analytics_id',
                'value' => null,
                'type' => 'string',
                'field' => [
                    'name' => 'value',
                    'type' => 'text',
                    'label' => 'Google Analytics ID',
                    'hint' => 'Note: This analytics id will be used to send analytics data.',
                ],
            ],
            [
                'option' => 'google_tag_manager_id',
                'value' => null,
                'type' => 'string',
                'field' => [
                    'name' => 'value',
                    'type' => 'text',
                    'label' => 'Google Tag Manager ID',
                    'hint' => 'Note: This tag manager id will be used to initiate google tag manager.',
                ],
            ],
            [
                'option' => 'google_analytics_url',
                'value' => null,
                'type' => 'string',
                'field' => [
                    'name' => 'value',
                    'type' => 'url',
                    'label' => 'Google Analytics URL',
                    'hint' => 'Note: This url from Google analytics dashboard code snippet.'
                ],
            ],
            [
                'option' => 'google_analytics_client_id',
                'value' => null,
                'type' => 'string',
                'field' => [
                    'name' => 'value',
                    'type' => 'text',
                    'label' => 'Google Analytics OAuth Client ID',
                    'hint' => 'Note: This credentials is used to access analytics reports'
                ],
            ],
            [
                'option' => 'google_analytics_client_secret',
                'value' => null,
                'type' => 'string',
                'field' => [
                    'name' => 'value',
                    'type' => 'text',
                    'label' => 'Google Analytics OAuth Client Secret',
                    'hint' => 'Note: This credentials is used to access analytics reports'
                ],
            ],
            [
                'option' => 'google_analytics_property_id',
                'value' => null,
                'type' => 'string',
                'field' => [
                    'name' => 'value',
                    'type' => 'text',
                    'label' => 'Google Analytics Property ID',
                    'hint' => 'Note: This credentials is used to access analytics reports'
                ],
            ],

        ];
    }
}
