<?php

namespace Modules\Management\SettingManagement\WebsiteSettings\Database\Seeders;

use Illuminate\Database\Seeder as SeederClass;
use Faker\Factory as Faker;

class Seeder extends SeederClass
{
    /**
     * Run the database seeds.
     php artisan db:seed --class="\Modules\Management\SettingManagement\WebsiteSettings\Seeder\Seeder"
     */
    static $SettingTitleModel = \Modules\Management\SettingManagement\WebsiteSettings\Database\Models\Model::class;
    static $SettingValueModel = \Modules\Management\SettingManagement\WebsiteSettings\Database\Models\SettingValueModel::class;



    public function setting_save($settings)
    {
        foreach ($settings as $title) {
            $setting_title = self::$SettingTitleModel::create([
                'title' => $title['title'],
            ]);

            foreach ($title['values'] as $value) {
                self::$SettingValueModel::create([
                    'setting_title_id' => $setting_title->id,
                    'title' => $setting_title->title,
                    'value' => isset($value['value']) ? $value['value'] : null,
                    // 'values' => array_key_exists('values', $value) ? $value['values'] : null,
                ]);
            }
        }
    }

    public function run()
    {

        $basic_settings = [
            [
                "group" => "basic_info",
                "title" => "site_name",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "email",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "website",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "fax_number",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "header_logo",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "footer_logo",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "image",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "fabicon",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "opening_time",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "closing_time",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "slogan",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "marquee",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "basic_info",
                "title" => "copy_right",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
        ];

        $this->setting_save($basic_settings);

        $contact_information_settings = [
            [
                "group" => "contact_information",
                "title" => "phone_numbers",
                "values" => [
                    [
                        "value" => ""
                    ],
                ],

            ],
            [
                "group" => "contact_information",
                "title" => "whatsapp",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "contact_information",
                "title" => "telegram",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "contact_information",
                "title" => "emails",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "contact_information",
                "title" => "map_link",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],

            [
                "group" => "contact_information",
                "title" => "address",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
        ];

        $this->setting_save($contact_information_settings);

        $social_media_settings = [
            ["group" => "social_media", "title" => "facebook",  "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "instagram", "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "twitter",   "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "linkedin",  "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "youtube",   "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "pinterest", "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "tiktok",    "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "snapchat",  "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "whatsapp",  "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "telegram",  "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "github",    "values" => [["value" => ""]]],
            ["group" => "social_media", "title" => "discord",   "values" => [["value" => ""]]],
        ];

        $this->setting_save($social_media_settings);
        $smtp_settings = [
            [
                "group" => "smtp",
                "title" => "mail_host",
                "values" => [
                    [
                        "value" => "", // empty: mail goes out through the platform (App\Support\ShopMail)
                    ],
                ]
            ],
            [
                "group" => "smtp",
                "title" => "mail_port",
                "values" => [
                    [
                        "value" => "465", // Typical SMTP secure port
                    ],
                ]
            ],
            [
                "group" => "smtp",
                "title" => "mail_username",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "smtp",
                "title" => "mail_password",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "smtp",
                "title" => "mail_encryption",
                "values" => [
                    [
                        "value" => "ssl", // SSL or TLS
                    ],
                ]
            ],
            [
                "group" => "smtp",
                "title" => "mail_from_address",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "smtp",
                "title" => "mail_from_name",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
        ];


        $this->setting_save($smtp_settings);

        $seo_settings = [
            [
                "group" => "seo",
                "title" => "meta_title",
                "values" => [
                    [
                        "value" => "",

                    ],
                ]
            ],
            [
                "group" => "seo",
                "title" => "meta_description",
                "values" => [
                    [
                        "value" => "",

                    ],
                ]
            ],
            [
                "group" => "seo",
                "title" => "image",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "seo",
                "title" => "canonical_url",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "seo",
                "title" => "meta_keywords",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [
                "group" => "seo",
                "title" => "meta_tag",
                "values" => [
                    [
                        "value" => "",

                    ],
                ]
            ],
            [
                "group" => "seo",
                "title" => "meta_schema_tag",
                "values" => [
                    [
                        "value" => "",

                    ],
                ]
            ],
        ];

        $this->setting_save($seo_settings);

        $seo_extended_settings = [
            ["group" => "seo_extended", "title" => "og_title",                  "values" => [["value" => ""]]],
            ["group" => "seo_extended", "title" => "og_description",             "values" => [["value" => ""]]],
            ["group" => "seo_extended", "title" => "og_image",                   "values" => [["value" => ""]]],
            ["group" => "seo_extended", "title" => "twitter_card",               "values" => [["value" => "summary_large_image"]]],
            ["group" => "seo_extended", "title" => "twitter_site",               "values" => [["value" => ""]]],
            ["group" => "seo_extended", "title" => "robots_meta",                "values" => [["value" => "index, follow"]]],
            ["group" => "seo_extended", "title" => "google_analytics_id",        "values" => [["value" => ""]]],
            ["group" => "seo_extended", "title" => "google_tag_manager_id",      "values" => [["value" => ""]]],
            ["group" => "seo_extended", "title" => "google_search_console_code", "values" => [["value" => ""]]],
            ["group" => "seo_extended", "title" => "facebook_pixel_id",          "values" => [["value" => ""]]],
        ];

        $this->setting_save($seo_extended_settings);

        $payment_settings = [
            // Mobile banking
            ["group" => "payment", "title" => "bkash_account_number",    "values" => [["value" => ""]]],
            ["group" => "payment", "title" => "bkash_account_type",      "values" => [["value" => "Personal"]]],
            ["group" => "payment", "title" => "nagad_account_number",    "values" => [["value" => ""]]],
            ["group" => "payment", "title" => "nagad_account_type",      "values" => [["value" => "Personal"]]],
            ["group" => "payment", "title" => "rocket_account_number",   "values" => [["value" => ""]]],
            ["group" => "payment", "title" => "rocket_account_type",     "values" => [["value" => "Personal"]]],
            // Bank account
            ["group" => "payment", "title" => "bank_name",               "values" => [["value" => ""]]],
            ["group" => "payment", "title" => "bank_account_name",       "values" => [["value" => ""]]],
            ["group" => "payment", "title" => "bank_account_number",     "values" => [["value" => ""]]],
            ["group" => "payment", "title" => "bank_branch_name",        "values" => [["value" => ""]]],
            ["group" => "payment", "title" => "bank_routing_number",     "values" => [["value" => ""]]],
            // Payment gateway
            ["group" => "payment", "title" => "payment_gateway",         "values" => [["value" => "sslcommerz"]]],
            ["group" => "payment", "title" => "payment_gateway_mode",    "values" => [["value" => "sandbox"]]],
            ["group" => "payment", "title" => "payment_store_id",        "values" => [["value" => ""]]],
            ["group" => "payment", "title" => "payment_store_password",  "values" => [["value" => ""]]],
            // Accepted cards
            ["group" => "payment", "title" => "accept_visa",             "values" => [["value" => "yes"]]],
            ["group" => "payment", "title" => "accept_mastercard",       "values" => [["value" => "yes"]]],
            ["group" => "payment", "title" => "accept_amex",             "values" => [["value" => "no"]]],
        ];

        $this->setting_save($payment_settings);

        $pages = [
            [

                "group" => 'pages',
                "title" => "short_intro",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [

                "group" => 'pages',
                "title" => "home_page_descrption",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [

                "group" => 'pages',
                "title" => "about_us",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
            [

                "group" => 'pages',
                "title" => "terms_and_condition",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],


            [

                "group" => 'pages',
                "title" => "coockies_policy",
                "values" => [
                    [

                        "value" => "",
                    ],
                ]
            ],
            [

                "group" => 'pages',
                "title" => "sitemap",
                "values" => [
                    [
                        "value" => "",
                    ],
                ]
            ],
        ];

        $this->setting_save($pages);
    }
}
