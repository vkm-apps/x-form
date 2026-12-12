<?php

namespace VkmApps\XForm\Support;

use BackedEnum;
use Locale;

class Countries
{
    /**
     * Anchor ISO country codes for shared international dialing prefixes.
     * Used when resolving ambiguous prefixes (e.g. +1 -> US, +44 -> GB, +7 -> RU).
     *
     * @var array<string, string>
     */
    public const array SHARED_DIAL_ANCHORS = [
        '+1' => 'US',
        '+7' => 'RU',
        '+39' => 'IT',
        '+44' => 'GB',
        '+47' => 'NO',
        '+61' => 'AU',
        '+64' => 'NZ',
        '+212' => 'MA',
        '+262' => 'RE',
        '+358' => 'FI',
        '+500' => 'FK',
        '+590' => 'GP',
        '+599' => 'CW',
        '+672' => 'NF',
    ];

    /** @var array<string, array{iso: string, name: string, dial: string, flag: string, language: string, locale: string}>|null */
    private static ?array $byIso = null;

    /** @var array<string, true>|null */
    private static ?array $dialMap = null;

    /**
     * Return all supported countries (250 entries: 249 ISO 3166-1 alpha-2 + XK Kosovo).
     *
     * @return array<int, array{iso: string, name: string, dial: string, flag: string, language: string, locale: string}>
     */
    public static function all(): array
    {
        return [
            ['iso' => 'AF', 'name' => 'Afghanistan', 'dial' => '+93', 'flag' => '🇦🇫', 'language' => 'fa', 'locale' => 'fa_AF'],
            ['iso' => 'AX', 'name' => 'Åland Islands', 'dial' => '+358', 'flag' => '🇦🇽', 'language' => 'sv', 'locale' => 'sv_AX'],
            ['iso' => 'AL', 'name' => 'Albania', 'dial' => '+355', 'flag' => '🇦🇱', 'language' => 'sq', 'locale' => 'sq_AL'],
            ['iso' => 'DZ', 'name' => 'Algeria', 'dial' => '+213', 'flag' => '🇩🇿', 'language' => 'ar', 'locale' => 'ar_DZ'],
            ['iso' => 'AS', 'name' => 'American Samoa', 'dial' => '+1684', 'flag' => '🇦🇸', 'language' => 'sm', 'locale' => 'sm_AS'],
            ['iso' => 'AD', 'name' => 'Andorra', 'dial' => '+376', 'flag' => '🇦🇩', 'language' => 'ca', 'locale' => 'ca_AD'],
            ['iso' => 'AO', 'name' => 'Angola', 'dial' => '+244', 'flag' => '🇦🇴', 'language' => 'pt', 'locale' => 'pt_AO'],
            ['iso' => 'AI', 'name' => 'Anguilla', 'dial' => '+1264', 'flag' => '🇦🇮', 'language' => 'en', 'locale' => 'en_AI'],
            ['iso' => 'AQ', 'name' => 'Antarctica', 'dial' => '+672', 'flag' => '🇦🇶', 'language' => 'en', 'locale' => 'en_AQ'],
            ['iso' => 'AG', 'name' => 'Antigua and Barbuda', 'dial' => '+1268', 'flag' => '🇦🇬', 'language' => 'en', 'locale' => 'en_AG'],
            ['iso' => 'AR', 'name' => 'Argentina', 'dial' => '+54', 'flag' => '🇦🇷', 'language' => 'es', 'locale' => 'es_AR'],
            ['iso' => 'AM', 'name' => 'Armenia', 'dial' => '+374', 'flag' => '🇦🇲', 'language' => 'hy', 'locale' => 'hy_AM'],
            ['iso' => 'AW', 'name' => 'Aruba', 'dial' => '+297', 'flag' => '🇦🇼', 'language' => 'nl', 'locale' => 'nl_AW'],
            ['iso' => 'AU', 'name' => 'Australia', 'dial' => '+61', 'flag' => '🇦🇺', 'language' => 'en', 'locale' => 'en_AU'],
            ['iso' => 'AT', 'name' => 'Austria', 'dial' => '+43', 'flag' => '🇦🇹', 'language' => 'de', 'locale' => 'de_AT'],
            ['iso' => 'AZ', 'name' => 'Azerbaijan', 'dial' => '+994', 'flag' => '🇦🇿', 'language' => 'az', 'locale' => 'az_AZ'],
            ['iso' => 'BS', 'name' => 'Bahamas', 'dial' => '+1242', 'flag' => '🇧🇸', 'language' => 'en', 'locale' => 'en_BS'],
            ['iso' => 'BH', 'name' => 'Bahrain', 'dial' => '+973', 'flag' => '🇧🇭', 'language' => 'ar', 'locale' => 'ar_BH'],
            ['iso' => 'BD', 'name' => 'Bangladesh', 'dial' => '+880', 'flag' => '🇧🇩', 'language' => 'bn', 'locale' => 'bn_BD'],
            ['iso' => 'BB', 'name' => 'Barbados', 'dial' => '+1246', 'flag' => '🇧🇧', 'language' => 'en', 'locale' => 'en_BB'],
            ['iso' => 'BY', 'name' => 'Belarus', 'dial' => '+375', 'flag' => '🇧🇾', 'language' => 'be', 'locale' => 'be_BY'],
            ['iso' => 'BE', 'name' => 'Belgium', 'dial' => '+32', 'flag' => '🇧🇪', 'language' => 'nl', 'locale' => 'nl_BE'],
            ['iso' => 'BZ', 'name' => 'Belize', 'dial' => '+501', 'flag' => '🇧🇿', 'language' => 'en', 'locale' => 'en_BZ'],
            ['iso' => 'BJ', 'name' => 'Benin', 'dial' => '+229', 'flag' => '🇧🇯', 'language' => 'fr', 'locale' => 'fr_BJ'],
            ['iso' => 'BM', 'name' => 'Bermuda', 'dial' => '+1441', 'flag' => '🇧🇲', 'language' => 'en', 'locale' => 'en_BM'],
            ['iso' => 'BT', 'name' => 'Bhutan', 'dial' => '+975', 'flag' => '🇧🇹', 'language' => 'dz', 'locale' => 'dz_BT'],
            ['iso' => 'BO', 'name' => 'Bolivia', 'dial' => '+591', 'flag' => '🇧🇴', 'language' => 'es', 'locale' => 'es_BO'],
            ['iso' => 'BA', 'name' => 'Bosnia and Herzegovina', 'dial' => '+387', 'flag' => '🇧🇦', 'language' => 'bs', 'locale' => 'bs_BA'],
            ['iso' => 'BW', 'name' => 'Botswana', 'dial' => '+267', 'flag' => '🇧🇼', 'language' => 'en', 'locale' => 'en_BW'],
            ['iso' => 'BV', 'name' => 'Bouvet Island', 'dial' => '+47', 'flag' => '🇧🇻', 'language' => 'no', 'locale' => 'no_BV'],
            ['iso' => 'BR', 'name' => 'Brazil', 'dial' => '+55', 'flag' => '🇧🇷', 'language' => 'pt', 'locale' => 'pt_BR'],
            ['iso' => 'IO', 'name' => 'British Indian Ocean Territory', 'dial' => '+246', 'flag' => '🇮🇴', 'language' => 'en', 'locale' => 'en_IO'],
            ['iso' => 'VG', 'name' => 'British Virgin Islands', 'dial' => '+1284', 'flag' => '🇻🇬', 'language' => 'en', 'locale' => 'en_VG'],
            ['iso' => 'BN', 'name' => 'Brunei', 'dial' => '+673', 'flag' => '🇧🇳', 'language' => 'ms', 'locale' => 'ms_BN'],
            ['iso' => 'BG', 'name' => 'Bulgaria', 'dial' => '+359', 'flag' => '🇧🇬', 'language' => 'bg', 'locale' => 'bg_BG'],
            ['iso' => 'BF', 'name' => 'Burkina Faso', 'dial' => '+226', 'flag' => '🇧🇫', 'language' => 'fr', 'locale' => 'fr_BF'],
            ['iso' => 'BI', 'name' => 'Burundi', 'dial' => '+257', 'flag' => '🇧🇮', 'language' => 'rn', 'locale' => 'rn_BI'],
            ['iso' => 'KH', 'name' => 'Cambodia', 'dial' => '+855', 'flag' => '🇰🇭', 'language' => 'km', 'locale' => 'km_KH'],
            ['iso' => 'CM', 'name' => 'Cameroon', 'dial' => '+237', 'flag' => '🇨🇲', 'language' => 'fr', 'locale' => 'fr_CM'],
            ['iso' => 'CA', 'name' => 'Canada', 'dial' => '+1', 'flag' => '🇨🇦', 'language' => 'en', 'locale' => 'en_CA'],
            ['iso' => 'CV', 'name' => 'Cape Verde', 'dial' => '+238', 'flag' => '🇨🇻', 'language' => 'pt', 'locale' => 'pt_CV'],
            ['iso' => 'BQ', 'name' => 'Caribbean Netherlands', 'dial' => '+599', 'flag' => '🇧🇶', 'language' => 'pap', 'locale' => 'pap_BQ'],
            ['iso' => 'KY', 'name' => 'Cayman Islands', 'dial' => '+1345', 'flag' => '🇰🇾', 'language' => 'en', 'locale' => 'en_KY'],
            ['iso' => 'CF', 'name' => 'Central African Republic', 'dial' => '+236', 'flag' => '🇨🇫', 'language' => 'sg', 'locale' => 'sg_CF'],
            ['iso' => 'TD', 'name' => 'Chad', 'dial' => '+235', 'flag' => '🇹🇩', 'language' => 'ar', 'locale' => 'ar_TD'],
            ['iso' => 'CL', 'name' => 'Chile', 'dial' => '+56', 'flag' => '🇨🇱', 'language' => 'es', 'locale' => 'es_CL'],
            ['iso' => 'CN', 'name' => 'China', 'dial' => '+86', 'flag' => '🇨🇳', 'language' => 'zh', 'locale' => 'zh_CN'],
            ['iso' => 'CX', 'name' => 'Christmas Island', 'dial' => '+61', 'flag' => '🇨🇽', 'language' => 'en', 'locale' => 'en_CX'],
            ['iso' => 'CC', 'name' => 'Cocos (Keeling) Islands', 'dial' => '+61', 'flag' => '🇨🇨', 'language' => 'ms', 'locale' => 'ms_CC'],
            ['iso' => 'CO', 'name' => 'Colombia', 'dial' => '+57', 'flag' => '🇨🇴', 'language' => 'es', 'locale' => 'es_CO'],
            ['iso' => 'KM', 'name' => 'Comoros', 'dial' => '+269', 'flag' => '🇰🇲', 'language' => 'ar', 'locale' => 'ar_KM'],
            ['iso' => 'CG', 'name' => 'Congo', 'dial' => '+242', 'flag' => '🇨🇬', 'language' => 'fr', 'locale' => 'fr_CG'],
            ['iso' => 'CD', 'name' => 'Congo (DRC)', 'dial' => '+243', 'flag' => '🇨🇩', 'language' => 'fr', 'locale' => 'fr_CD'],
            ['iso' => 'CK', 'name' => 'Cook Islands', 'dial' => '+682', 'flag' => '🇨🇰', 'language' => 'en', 'locale' => 'en_CK'],
            ['iso' => 'CR', 'name' => 'Costa Rica', 'dial' => '+506', 'flag' => '🇨🇷', 'language' => 'es', 'locale' => 'es_CR'],
            ['iso' => 'CI', 'name' => 'Côte d\'Ivoire', 'dial' => '+225', 'flag' => '🇨🇮', 'language' => 'fr', 'locale' => 'fr_CI'],
            ['iso' => 'HR', 'name' => 'Croatia', 'dial' => '+385', 'flag' => '🇭🇷', 'language' => 'hr', 'locale' => 'hr_HR'],
            ['iso' => 'CU', 'name' => 'Cuba', 'dial' => '+53', 'flag' => '🇨🇺', 'language' => 'es', 'locale' => 'es_CU'],
            ['iso' => 'CW', 'name' => 'Curaçao', 'dial' => '+599', 'flag' => '🇨🇼', 'language' => 'pap', 'locale' => 'pap_CW'],
            ['iso' => 'CY', 'name' => 'Cyprus', 'dial' => '+357', 'flag' => '🇨🇾', 'language' => 'el', 'locale' => 'el_CY'],
            ['iso' => 'CZ', 'name' => 'Czechia', 'dial' => '+420', 'flag' => '🇨🇿', 'language' => 'cs', 'locale' => 'cs_CZ'],
            ['iso' => 'DK', 'name' => 'Denmark', 'dial' => '+45', 'flag' => '🇩🇰', 'language' => 'da', 'locale' => 'da_DK'],
            ['iso' => 'DJ', 'name' => 'Djibouti', 'dial' => '+253', 'flag' => '🇩🇯', 'language' => 'fr', 'locale' => 'fr_DJ'],
            ['iso' => 'DM', 'name' => 'Dominica', 'dial' => '+1767', 'flag' => '🇩🇲', 'language' => 'en', 'locale' => 'en_DM'],
            ['iso' => 'DO', 'name' => 'Dominican Republic', 'dial' => '+1809', 'flag' => '🇩🇴', 'language' => 'es', 'locale' => 'es_DO'],
            ['iso' => 'EC', 'name' => 'Ecuador', 'dial' => '+593', 'flag' => '🇪🇨', 'language' => 'es', 'locale' => 'es_EC'],
            ['iso' => 'EG', 'name' => 'Egypt', 'dial' => '+20', 'flag' => '🇪🇬', 'language' => 'ar', 'locale' => 'ar_EG'],
            ['iso' => 'SV', 'name' => 'El Salvador', 'dial' => '+503', 'flag' => '🇸🇻', 'language' => 'es', 'locale' => 'es_SV'],
            ['iso' => 'GQ', 'name' => 'Equatorial Guinea', 'dial' => '+240', 'flag' => '🇬🇶', 'language' => 'es', 'locale' => 'es_GQ'],
            ['iso' => 'ER', 'name' => 'Eritrea', 'dial' => '+291', 'flag' => '🇪🇷', 'language' => 'ti', 'locale' => 'ti_ER'],
            ['iso' => 'EE', 'name' => 'Estonia', 'dial' => '+372', 'flag' => '🇪🇪', 'language' => 'et', 'locale' => 'et_EE'],
            ['iso' => 'SZ', 'name' => 'Eswatini', 'dial' => '+268', 'flag' => '🇸🇿', 'language' => 'en', 'locale' => 'en_SZ'],
            ['iso' => 'ET', 'name' => 'Ethiopia', 'dial' => '+251', 'flag' => '🇪🇹', 'language' => 'am', 'locale' => 'am_ET'],
            ['iso' => 'FK', 'name' => 'Falkland Islands', 'dial' => '+500', 'flag' => '🇫🇰', 'language' => 'en', 'locale' => 'en_FK'],
            ['iso' => 'FO', 'name' => 'Faroe Islands', 'dial' => '+298', 'flag' => '🇫🇴', 'language' => 'fo', 'locale' => 'fo_FO'],
            ['iso' => 'FJ', 'name' => 'Fiji', 'dial' => '+679', 'flag' => '🇫🇯', 'language' => 'en', 'locale' => 'en_FJ'],
            ['iso' => 'FI', 'name' => 'Finland', 'dial' => '+358', 'flag' => '🇫🇮', 'language' => 'fi', 'locale' => 'fi_FI'],
            ['iso' => 'FR', 'name' => 'France', 'dial' => '+33', 'flag' => '🇫🇷', 'language' => 'fr', 'locale' => 'fr_FR'],
            ['iso' => 'GF', 'name' => 'French Guiana', 'dial' => '+594', 'flag' => '🇬🇫', 'language' => 'fr', 'locale' => 'fr_GF'],
            ['iso' => 'PF', 'name' => 'French Polynesia', 'dial' => '+689', 'flag' => '🇵🇫', 'language' => 'fr', 'locale' => 'fr_PF'],
            ['iso' => 'TF', 'name' => 'French Southern Territories', 'dial' => '+262', 'flag' => '🇹🇫', 'language' => 'fr', 'locale' => 'fr_TF'],
            ['iso' => 'GA', 'name' => 'Gabon', 'dial' => '+241', 'flag' => '🇬🇦', 'language' => 'fr', 'locale' => 'fr_GA'],
            ['iso' => 'GM', 'name' => 'Gambia', 'dial' => '+220', 'flag' => '🇬🇲', 'language' => 'en', 'locale' => 'en_GM'],
            ['iso' => 'GE', 'name' => 'Georgia', 'dial' => '+995', 'flag' => '🇬🇪', 'language' => 'ka', 'locale' => 'ka_GE'],
            ['iso' => 'DE', 'name' => 'Germany', 'dial' => '+49', 'flag' => '🇩🇪', 'language' => 'de', 'locale' => 'de_DE'],
            ['iso' => 'GH', 'name' => 'Ghana', 'dial' => '+233', 'flag' => '🇬🇭', 'language' => 'ak', 'locale' => 'ak_GH'],
            ['iso' => 'GI', 'name' => 'Gibraltar', 'dial' => '+350', 'flag' => '🇬🇮', 'language' => 'en', 'locale' => 'en_GI'],
            ['iso' => 'GR', 'name' => 'Greece', 'dial' => '+30', 'flag' => '🇬🇷', 'language' => 'el', 'locale' => 'el_GR'],
            ['iso' => 'GL', 'name' => 'Greenland', 'dial' => '+299', 'flag' => '🇬🇱', 'language' => 'kl', 'locale' => 'kl_GL'],
            ['iso' => 'GD', 'name' => 'Grenada', 'dial' => '+1473', 'flag' => '🇬🇩', 'language' => 'en', 'locale' => 'en_GD'],
            ['iso' => 'GP', 'name' => 'Guadeloupe', 'dial' => '+590', 'flag' => '🇬🇵', 'language' => 'fr', 'locale' => 'fr_GP'],
            ['iso' => 'GU', 'name' => 'Guam', 'dial' => '+1671', 'flag' => '🇬🇺', 'language' => 'en', 'locale' => 'en_GU'],
            ['iso' => 'GT', 'name' => 'Guatemala', 'dial' => '+502', 'flag' => '🇬🇹', 'language' => 'es', 'locale' => 'es_GT'],
            ['iso' => 'GG', 'name' => 'Guernsey', 'dial' => '+44', 'flag' => '🇬🇬', 'language' => 'en', 'locale' => 'en_GG'],
            ['iso' => 'GN', 'name' => 'Guinea', 'dial' => '+224', 'flag' => '🇬🇳', 'language' => 'fr', 'locale' => 'fr_GN'],
            ['iso' => 'GW', 'name' => 'Guinea-Bissau', 'dial' => '+245', 'flag' => '🇬🇼', 'language' => 'pt', 'locale' => 'pt_GW'],
            ['iso' => 'GY', 'name' => 'Guyana', 'dial' => '+592', 'flag' => '🇬🇾', 'language' => 'en', 'locale' => 'en_GY'],
            ['iso' => 'HT', 'name' => 'Haiti', 'dial' => '+509', 'flag' => '🇭🇹', 'language' => 'ht', 'locale' => 'ht_HT'],
            ['iso' => 'HM', 'name' => 'Heard Island and McDonald Islands', 'dial' => '+672', 'flag' => '🇭🇲', 'language' => 'en', 'locale' => 'en_HM'],
            ['iso' => 'HN', 'name' => 'Honduras', 'dial' => '+504', 'flag' => '🇭🇳', 'language' => 'es', 'locale' => 'es_HN'],
            ['iso' => 'HK', 'name' => 'Hong Kong', 'dial' => '+852', 'flag' => '🇭🇰', 'language' => 'zh', 'locale' => 'zh_HK'],
            ['iso' => 'HU', 'name' => 'Hungary', 'dial' => '+36', 'flag' => '🇭🇺', 'language' => 'hu', 'locale' => 'hu_HU'],
            ['iso' => 'IS', 'name' => 'Iceland', 'dial' => '+354', 'flag' => '🇮🇸', 'language' => 'is', 'locale' => 'is_IS'],
            ['iso' => 'IN', 'name' => 'India', 'dial' => '+91', 'flag' => '🇮🇳', 'language' => 'hi', 'locale' => 'hi_IN'],
            ['iso' => 'ID', 'name' => 'Indonesia', 'dial' => '+62', 'flag' => '🇮🇩', 'language' => 'id', 'locale' => 'id_ID'],
            ['iso' => 'IR', 'name' => 'Iran', 'dial' => '+98', 'flag' => '🇮🇷', 'language' => 'fa', 'locale' => 'fa_IR'],
            ['iso' => 'IQ', 'name' => 'Iraq', 'dial' => '+964', 'flag' => '🇮🇶', 'language' => 'ar', 'locale' => 'ar_IQ'],
            ['iso' => 'IE', 'name' => 'Ireland', 'dial' => '+353', 'flag' => '🇮🇪', 'language' => 'en', 'locale' => 'en_IE'],
            ['iso' => 'IM', 'name' => 'Isle of Man', 'dial' => '+44', 'flag' => '🇮🇲', 'language' => 'en', 'locale' => 'en_IM'],
            ['iso' => 'IL', 'name' => 'Israel', 'dial' => '+972', 'flag' => '🇮🇱', 'language' => 'he', 'locale' => 'he_IL'],
            ['iso' => 'IT', 'name' => 'Italy', 'dial' => '+39', 'flag' => '🇮🇹', 'language' => 'it', 'locale' => 'it_IT'],
            ['iso' => 'JM', 'name' => 'Jamaica', 'dial' => '+1876', 'flag' => '🇯🇲', 'language' => 'en', 'locale' => 'en_JM'],
            ['iso' => 'JP', 'name' => 'Japan', 'dial' => '+81', 'flag' => '🇯🇵', 'language' => 'ja', 'locale' => 'ja_JP'],
            ['iso' => 'JE', 'name' => 'Jersey', 'dial' => '+44', 'flag' => '🇯🇪', 'language' => 'en', 'locale' => 'en_JE'],
            ['iso' => 'JO', 'name' => 'Jordan', 'dial' => '+962', 'flag' => '🇯🇴', 'language' => 'ar', 'locale' => 'ar_JO'],
            ['iso' => 'KZ', 'name' => 'Kazakhstan', 'dial' => '+7', 'flag' => '🇰🇿', 'language' => 'ru', 'locale' => 'ru_KZ'],
            ['iso' => 'KE', 'name' => 'Kenya', 'dial' => '+254', 'flag' => '🇰🇪', 'language' => 'sw', 'locale' => 'sw_KE'],
            ['iso' => 'KI', 'name' => 'Kiribati', 'dial' => '+686', 'flag' => '🇰🇮', 'language' => 'en', 'locale' => 'en_KI'],
            ['iso' => 'XK', 'name' => 'Kosovo', 'dial' => '+383', 'flag' => '🇽🇰', 'language' => 'sq', 'locale' => 'sq_XK'],
            ['iso' => 'KW', 'name' => 'Kuwait', 'dial' => '+965', 'flag' => '🇰🇼', 'language' => 'ar', 'locale' => 'ar_KW'],
            ['iso' => 'KG', 'name' => 'Kyrgyzstan', 'dial' => '+996', 'flag' => '🇰🇬', 'language' => 'ky', 'locale' => 'ky_KG'],
            ['iso' => 'LA', 'name' => 'Laos', 'dial' => '+856', 'flag' => '🇱🇦', 'language' => 'lo', 'locale' => 'lo_LA'],
            ['iso' => 'LV', 'name' => 'Latvia', 'dial' => '+371', 'flag' => '🇱🇻', 'language' => 'lv', 'locale' => 'lv_LV'],
            ['iso' => 'LB', 'name' => 'Lebanon', 'dial' => '+961', 'flag' => '🇱🇧', 'language' => 'ar', 'locale' => 'ar_LB'],
            ['iso' => 'LS', 'name' => 'Lesotho', 'dial' => '+266', 'flag' => '🇱🇸', 'language' => 'st', 'locale' => 'st_LS'],
            ['iso' => 'LR', 'name' => 'Liberia', 'dial' => '+231', 'flag' => '🇱🇷', 'language' => 'en', 'locale' => 'en_LR'],
            ['iso' => 'LY', 'name' => 'Libya', 'dial' => '+218', 'flag' => '🇱🇾', 'language' => 'ar', 'locale' => 'ar_LY'],
            ['iso' => 'LI', 'name' => 'Liechtenstein', 'dial' => '+423', 'flag' => '🇱🇮', 'language' => 'de', 'locale' => 'de_LI'],
            ['iso' => 'LT', 'name' => 'Lithuania', 'dial' => '+370', 'flag' => '🇱🇹', 'language' => 'lt', 'locale' => 'lt_LT'],
            ['iso' => 'LU', 'name' => 'Luxembourg', 'dial' => '+352', 'flag' => '🇱🇺', 'language' => 'fr', 'locale' => 'fr_LU'],
            ['iso' => 'MO', 'name' => 'Macau', 'dial' => '+853', 'flag' => '🇲🇴', 'language' => 'zh', 'locale' => 'zh_MO'],
            ['iso' => 'MG', 'name' => 'Madagascar', 'dial' => '+261', 'flag' => '🇲🇬', 'language' => 'mg', 'locale' => 'mg_MG'],
            ['iso' => 'MW', 'name' => 'Malawi', 'dial' => '+265', 'flag' => '🇲🇼', 'language' => 'en', 'locale' => 'en_MW'],
            ['iso' => 'MY', 'name' => 'Malaysia', 'dial' => '+60', 'flag' => '🇲🇾', 'language' => 'ms', 'locale' => 'ms_MY'],
            ['iso' => 'MV', 'name' => 'Maldives', 'dial' => '+960', 'flag' => '🇲🇻', 'language' => 'dv', 'locale' => 'dv_MV'],
            ['iso' => 'ML', 'name' => 'Mali', 'dial' => '+223', 'flag' => '🇲🇱', 'language' => 'bm', 'locale' => 'bm_ML'],
            ['iso' => 'MT', 'name' => 'Malta', 'dial' => '+356', 'flag' => '🇲🇹', 'language' => 'mt', 'locale' => 'mt_MT'],
            ['iso' => 'MH', 'name' => 'Marshall Islands', 'dial' => '+692', 'flag' => '🇲🇭', 'language' => 'en', 'locale' => 'en_MH'],
            ['iso' => 'MQ', 'name' => 'Martinique', 'dial' => '+596', 'flag' => '🇲🇶', 'language' => 'fr', 'locale' => 'fr_MQ'],
            ['iso' => 'MR', 'name' => 'Mauritania', 'dial' => '+222', 'flag' => '🇲🇷', 'language' => 'ar', 'locale' => 'ar_MR'],
            ['iso' => 'MU', 'name' => 'Mauritius', 'dial' => '+230', 'flag' => '🇲🇺', 'language' => 'fr', 'locale' => 'fr_MU'],
            ['iso' => 'YT', 'name' => 'Mayotte', 'dial' => '+262', 'flag' => '🇾🇹', 'language' => 'fr', 'locale' => 'fr_YT'],
            ['iso' => 'MX', 'name' => 'Mexico', 'dial' => '+52', 'flag' => '🇲🇽', 'language' => 'es', 'locale' => 'es_MX'],
            ['iso' => 'FM', 'name' => 'Micronesia', 'dial' => '+691', 'flag' => '🇫🇲', 'language' => 'en', 'locale' => 'en_FM'],
            ['iso' => 'MD', 'name' => 'Moldova', 'dial' => '+373', 'flag' => '🇲🇩', 'language' => 'ro', 'locale' => 'ro_MD'],
            ['iso' => 'MC', 'name' => 'Monaco', 'dial' => '+377', 'flag' => '🇲🇨', 'language' => 'fr', 'locale' => 'fr_MC'],
            ['iso' => 'MN', 'name' => 'Mongolia', 'dial' => '+976', 'flag' => '🇲🇳', 'language' => 'mn', 'locale' => 'mn_MN'],
            ['iso' => 'ME', 'name' => 'Montenegro', 'dial' => '+382', 'flag' => '🇲🇪', 'language' => 'sr', 'locale' => 'sr_ME'],
            ['iso' => 'MS', 'name' => 'Montserrat', 'dial' => '+1664', 'flag' => '🇲🇸', 'language' => 'en', 'locale' => 'en_MS'],
            ['iso' => 'MA', 'name' => 'Morocco', 'dial' => '+212', 'flag' => '🇲🇦', 'language' => 'ar', 'locale' => 'ar_MA'],
            ['iso' => 'MZ', 'name' => 'Mozambique', 'dial' => '+258', 'flag' => '🇲🇿', 'language' => 'pt', 'locale' => 'pt_MZ'],
            ['iso' => 'MM', 'name' => 'Myanmar', 'dial' => '+95', 'flag' => '🇲🇲', 'language' => 'my', 'locale' => 'my_MM'],
            ['iso' => 'NA', 'name' => 'Namibia', 'dial' => '+264', 'flag' => '🇳🇦', 'language' => 'af', 'locale' => 'af_NA'],
            ['iso' => 'NR', 'name' => 'Nauru', 'dial' => '+674', 'flag' => '🇳🇷', 'language' => 'en', 'locale' => 'en_NR'],
            ['iso' => 'NP', 'name' => 'Nepal', 'dial' => '+977', 'flag' => '🇳🇵', 'language' => 'ne', 'locale' => 'ne_NP'],
            ['iso' => 'NL', 'name' => 'Netherlands', 'dial' => '+31', 'flag' => '🇳🇱', 'language' => 'nl', 'locale' => 'nl_NL'],
            ['iso' => 'NC', 'name' => 'New Caledonia', 'dial' => '+687', 'flag' => '🇳🇨', 'language' => 'fr', 'locale' => 'fr_NC'],
            ['iso' => 'NZ', 'name' => 'New Zealand', 'dial' => '+64', 'flag' => '🇳🇿', 'language' => 'en', 'locale' => 'en_NZ'],
            ['iso' => 'NI', 'name' => 'Nicaragua', 'dial' => '+505', 'flag' => '🇳🇮', 'language' => 'es', 'locale' => 'es_NI'],
            ['iso' => 'NE', 'name' => 'Niger', 'dial' => '+227', 'flag' => '🇳🇪', 'language' => 'ha', 'locale' => 'ha_NE'],
            ['iso' => 'NG', 'name' => 'Nigeria', 'dial' => '+234', 'flag' => '🇳🇬', 'language' => 'en', 'locale' => 'en_NG'],
            ['iso' => 'NU', 'name' => 'Niue', 'dial' => '+683', 'flag' => '🇳🇺', 'language' => 'en', 'locale' => 'en_NU'],
            ['iso' => 'NF', 'name' => 'Norfolk Island', 'dial' => '+672', 'flag' => '🇳🇫', 'language' => 'en', 'locale' => 'en_NF'],
            ['iso' => 'KP', 'name' => 'North Korea', 'dial' => '+850', 'flag' => '🇰🇵', 'language' => 'ko', 'locale' => 'ko_KP'],
            ['iso' => 'MK', 'name' => 'North Macedonia', 'dial' => '+389', 'flag' => '🇲🇰', 'language' => 'mk', 'locale' => 'mk_MK'],
            ['iso' => 'MP', 'name' => 'Northern Mariana Islands', 'dial' => '+1670', 'flag' => '🇲🇵', 'language' => 'en', 'locale' => 'en_MP'],
            ['iso' => 'NO', 'name' => 'Norway', 'dial' => '+47', 'flag' => '🇳🇴', 'language' => 'nb', 'locale' => 'nb_NO'],
            ['iso' => 'OM', 'name' => 'Oman', 'dial' => '+968', 'flag' => '🇴🇲', 'language' => 'ar', 'locale' => 'ar_OM'],
            ['iso' => 'PK', 'name' => 'Pakistan', 'dial' => '+92', 'flag' => '🇵🇰', 'language' => 'ur', 'locale' => 'ur_PK'],
            ['iso' => 'PW', 'name' => 'Palau', 'dial' => '+680', 'flag' => '🇵🇼', 'language' => 'pau', 'locale' => 'pau_PW'],
            ['iso' => 'PS', 'name' => 'Palestine', 'dial' => '+970', 'flag' => '🇵🇸', 'language' => 'ar', 'locale' => 'ar_PS'],
            ['iso' => 'PA', 'name' => 'Panama', 'dial' => '+507', 'flag' => '🇵🇦', 'language' => 'es', 'locale' => 'es_PA'],
            ['iso' => 'PG', 'name' => 'Papua New Guinea', 'dial' => '+675', 'flag' => '🇵🇬', 'language' => 'tpi', 'locale' => 'tpi_PG'],
            ['iso' => 'PY', 'name' => 'Paraguay', 'dial' => '+595', 'flag' => '🇵🇾', 'language' => 'gn', 'locale' => 'gn_PY'],
            ['iso' => 'PE', 'name' => 'Peru', 'dial' => '+51', 'flag' => '🇵🇪', 'language' => 'es', 'locale' => 'es_PE'],
            ['iso' => 'PH', 'name' => 'Philippines', 'dial' => '+63', 'flag' => '🇵🇭', 'language' => 'fil', 'locale' => 'fil_PH'],
            ['iso' => 'PN', 'name' => 'Pitcairn Islands', 'dial' => '+64', 'flag' => '🇵🇳', 'language' => 'en', 'locale' => 'en_PN'],
            ['iso' => 'PL', 'name' => 'Poland', 'dial' => '+48', 'flag' => '🇵🇱', 'language' => 'pl', 'locale' => 'pl_PL'],
            ['iso' => 'PT', 'name' => 'Portugal', 'dial' => '+351', 'flag' => '🇵🇹', 'language' => 'pt', 'locale' => 'pt_PT'],
            ['iso' => 'PR', 'name' => 'Puerto Rico', 'dial' => '+1787', 'flag' => '🇵🇷', 'language' => 'es', 'locale' => 'es_PR'],
            ['iso' => 'QA', 'name' => 'Qatar', 'dial' => '+974', 'flag' => '🇶🇦', 'language' => 'ar', 'locale' => 'ar_QA'],
            ['iso' => 'RE', 'name' => 'Réunion', 'dial' => '+262', 'flag' => '🇷🇪', 'language' => 'fr', 'locale' => 'fr_RE'],
            ['iso' => 'RO', 'name' => 'Romania', 'dial' => '+40', 'flag' => '🇷🇴', 'language' => 'ro', 'locale' => 'ro_RO'],
            ['iso' => 'RU', 'name' => 'Russia', 'dial' => '+7', 'flag' => '🇷🇺', 'language' => 'ru', 'locale' => 'ru_RU'],
            ['iso' => 'RW', 'name' => 'Rwanda', 'dial' => '+250', 'flag' => '🇷🇼', 'language' => 'rw', 'locale' => 'rw_RW'],
            ['iso' => 'BL', 'name' => 'Saint Barthélemy', 'dial' => '+590', 'flag' => '🇧🇱', 'language' => 'fr', 'locale' => 'fr_BL'],
            ['iso' => 'SH', 'name' => 'Saint Helena', 'dial' => '+290', 'flag' => '🇸🇭', 'language' => 'en', 'locale' => 'en_SH'],
            ['iso' => 'KN', 'name' => 'Saint Kitts and Nevis', 'dial' => '+1869', 'flag' => '🇰🇳', 'language' => 'en', 'locale' => 'en_KN'],
            ['iso' => 'LC', 'name' => 'Saint Lucia', 'dial' => '+1758', 'flag' => '🇱🇨', 'language' => 'en', 'locale' => 'en_LC'],
            ['iso' => 'MF', 'name' => 'Saint Martin', 'dial' => '+590', 'flag' => '🇲🇫', 'language' => 'fr', 'locale' => 'fr_MF'],
            ['iso' => 'PM', 'name' => 'Saint Pierre and Miquelon', 'dial' => '+508', 'flag' => '🇵🇲', 'language' => 'fr', 'locale' => 'fr_PM'],
            ['iso' => 'VC', 'name' => 'Saint Vincent and the Grenadines', 'dial' => '+1784', 'flag' => '🇻🇨', 'language' => 'en', 'locale' => 'en_VC'],
            ['iso' => 'WS', 'name' => 'Samoa', 'dial' => '+685', 'flag' => '🇼🇸', 'language' => 'sm', 'locale' => 'sm_WS'],
            ['iso' => 'SM', 'name' => 'San Marino', 'dial' => '+378', 'flag' => '🇸🇲', 'language' => 'it', 'locale' => 'it_SM'],
            ['iso' => 'ST', 'name' => 'São Tomé and Príncipe', 'dial' => '+239', 'flag' => '🇸🇹', 'language' => 'pt', 'locale' => 'pt_ST'],
            ['iso' => 'SA', 'name' => 'Saudi Arabia', 'dial' => '+966', 'flag' => '🇸🇦', 'language' => 'ar', 'locale' => 'ar_SA'],
            ['iso' => 'SN', 'name' => 'Senegal', 'dial' => '+221', 'flag' => '🇸🇳', 'language' => 'wo', 'locale' => 'wo_SN'],
            ['iso' => 'RS', 'name' => 'Serbia', 'dial' => '+381', 'flag' => '🇷🇸', 'language' => 'sr', 'locale' => 'sr_RS'],
            ['iso' => 'SC', 'name' => 'Seychelles', 'dial' => '+248', 'flag' => '🇸🇨', 'language' => 'fr', 'locale' => 'fr_SC'],
            ['iso' => 'SL', 'name' => 'Sierra Leone', 'dial' => '+232', 'flag' => '🇸🇱', 'language' => 'en', 'locale' => 'en_SL'],
            ['iso' => 'SG', 'name' => 'Singapore', 'dial' => '+65', 'flag' => '🇸🇬', 'language' => 'en', 'locale' => 'en_SG'],
            ['iso' => 'SX', 'name' => 'Sint Maarten', 'dial' => '+1721', 'flag' => '🇸🇽', 'language' => 'en', 'locale' => 'en_SX'],
            ['iso' => 'SK', 'name' => 'Slovakia', 'dial' => '+421', 'flag' => '🇸🇰', 'language' => 'sk', 'locale' => 'sk_SK'],
            ['iso' => 'SI', 'name' => 'Slovenia', 'dial' => '+386', 'flag' => '🇸🇮', 'language' => 'sl', 'locale' => 'sl_SI'],
            ['iso' => 'SB', 'name' => 'Solomon Islands', 'dial' => '+677', 'flag' => '🇸🇧', 'language' => 'en', 'locale' => 'en_SB'],
            ['iso' => 'SO', 'name' => 'Somalia', 'dial' => '+252', 'flag' => '🇸🇴', 'language' => 'so', 'locale' => 'so_SO'],
            ['iso' => 'ZA', 'name' => 'South Africa', 'dial' => '+27', 'flag' => '🇿🇦', 'language' => 'en', 'locale' => 'en_ZA'],
            ['iso' => 'GS', 'name' => 'South Georgia and the South Sandwich Islands', 'dial' => '+500', 'flag' => '🇬🇸', 'language' => 'en', 'locale' => 'en_GS'],
            ['iso' => 'KR', 'name' => 'South Korea', 'dial' => '+82', 'flag' => '🇰🇷', 'language' => 'ko', 'locale' => 'ko_KR'],
            ['iso' => 'SS', 'name' => 'South Sudan', 'dial' => '+211', 'flag' => '🇸🇸', 'language' => 'ar', 'locale' => 'ar_SS'],
            ['iso' => 'ES', 'name' => 'Spain', 'dial' => '+34', 'flag' => '🇪🇸', 'language' => 'es', 'locale' => 'es_ES'],
            ['iso' => 'LK', 'name' => 'Sri Lanka', 'dial' => '+94', 'flag' => '🇱🇰', 'language' => 'si', 'locale' => 'si_LK'],
            ['iso' => 'SD', 'name' => 'Sudan', 'dial' => '+249', 'flag' => '🇸🇩', 'language' => 'ar', 'locale' => 'ar_SD'],
            ['iso' => 'SR', 'name' => 'Suriname', 'dial' => '+597', 'flag' => '🇸🇷', 'language' => 'nl', 'locale' => 'nl_SR'],
            ['iso' => 'SJ', 'name' => 'Svalbard and Jan Mayen', 'dial' => '+47', 'flag' => '🇸🇯', 'language' => 'nb', 'locale' => 'nb_SJ'],
            ['iso' => 'SE', 'name' => 'Sweden', 'dial' => '+46', 'flag' => '🇸🇪', 'language' => 'sv', 'locale' => 'sv_SE'],
            ['iso' => 'CH', 'name' => 'Switzerland', 'dial' => '+41', 'flag' => '🇨🇭', 'language' => 'de', 'locale' => 'de_CH'],
            ['iso' => 'SY', 'name' => 'Syria', 'dial' => '+963', 'flag' => '🇸🇾', 'language' => 'ar', 'locale' => 'ar_SY'],
            ['iso' => 'TW', 'name' => 'Taiwan', 'dial' => '+886', 'flag' => '🇹🇼', 'language' => 'zh', 'locale' => 'zh_TW'],
            ['iso' => 'TJ', 'name' => 'Tajikistan', 'dial' => '+992', 'flag' => '🇹🇯', 'language' => 'tg', 'locale' => 'tg_TJ'],
            ['iso' => 'TZ', 'name' => 'Tanzania', 'dial' => '+255', 'flag' => '🇹🇿', 'language' => 'sw', 'locale' => 'sw_TZ'],
            ['iso' => 'TH', 'name' => 'Thailand', 'dial' => '+66', 'flag' => '🇹🇭', 'language' => 'th', 'locale' => 'th_TH'],
            ['iso' => 'TL', 'name' => 'Timor-Leste', 'dial' => '+670', 'flag' => '🇹🇱', 'language' => 'pt', 'locale' => 'pt_TL'],
            ['iso' => 'TG', 'name' => 'Togo', 'dial' => '+228', 'flag' => '🇹🇬', 'language' => 'fr', 'locale' => 'fr_TG'],
            ['iso' => 'TK', 'name' => 'Tokelau', 'dial' => '+690', 'flag' => '🇹🇰', 'language' => 'tkl', 'locale' => 'tkl_TK'],
            ['iso' => 'TO', 'name' => 'Tonga', 'dial' => '+676', 'flag' => '🇹🇴', 'language' => 'to', 'locale' => 'to_TO'],
            ['iso' => 'TT', 'name' => 'Trinidad and Tobago', 'dial' => '+1868', 'flag' => '🇹🇹', 'language' => 'en', 'locale' => 'en_TT'],
            ['iso' => 'TN', 'name' => 'Tunisia', 'dial' => '+216', 'flag' => '🇹🇳', 'language' => 'ar', 'locale' => 'ar_TN'],
            ['iso' => 'TR', 'name' => 'Turkey', 'dial' => '+90', 'flag' => '🇹🇷', 'language' => 'tr', 'locale' => 'tr_TR'],
            ['iso' => 'TM', 'name' => 'Turkmenistan', 'dial' => '+993', 'flag' => '🇹🇲', 'language' => 'tk', 'locale' => 'tk_TM'],
            ['iso' => 'TC', 'name' => 'Turks and Caicos Islands', 'dial' => '+1649', 'flag' => '🇹🇨', 'language' => 'en', 'locale' => 'en_TC'],
            ['iso' => 'TV', 'name' => 'Tuvalu', 'dial' => '+688', 'flag' => '🇹🇻', 'language' => 'tvl', 'locale' => 'tvl_TV'],
            ['iso' => 'UM', 'name' => 'U.S. Outlying Islands', 'dial' => '+1', 'flag' => '🇺🇲', 'language' => 'en', 'locale' => 'en_UM'],
            ['iso' => 'VI', 'name' => 'U.S. Virgin Islands', 'dial' => '+1340', 'flag' => '🇻🇮', 'language' => 'en', 'locale' => 'en_VI'],
            ['iso' => 'UG', 'name' => 'Uganda', 'dial' => '+256', 'flag' => '🇺🇬', 'language' => 'sw', 'locale' => 'sw_UG'],
            ['iso' => 'UA', 'name' => 'Ukraine', 'dial' => '+380', 'flag' => '🇺🇦', 'language' => 'uk', 'locale' => 'uk_UA'],
            ['iso' => 'AE', 'name' => 'United Arab Emirates', 'dial' => '+971', 'flag' => '🇦🇪', 'language' => 'ar', 'locale' => 'ar_AE'],
            ['iso' => 'GB', 'name' => 'United Kingdom', 'dial' => '+44', 'flag' => '🇬🇧', 'language' => 'en', 'locale' => 'en_GB'],
            ['iso' => 'US', 'name' => 'United States', 'dial' => '+1', 'flag' => '🇺🇸', 'language' => 'en', 'locale' => 'en_US'],
            ['iso' => 'UY', 'name' => 'Uruguay', 'dial' => '+598', 'flag' => '🇺🇾', 'language' => 'es', 'locale' => 'es_UY'],
            ['iso' => 'UZ', 'name' => 'Uzbekistan', 'dial' => '+998', 'flag' => '🇺🇿', 'language' => 'uz', 'locale' => 'uz_UZ'],
            ['iso' => 'VU', 'name' => 'Vanuatu', 'dial' => '+678', 'flag' => '🇻🇺', 'language' => 'bi', 'locale' => 'bi_VU'],
            ['iso' => 'VA', 'name' => 'Vatican City', 'dial' => '+379', 'flag' => '🇻🇦', 'language' => 'it', 'locale' => 'it_VA'],
            ['iso' => 'VE', 'name' => 'Venezuela', 'dial' => '+58', 'flag' => '🇻🇪', 'language' => 'es', 'locale' => 'es_VE'],
            ['iso' => 'VN', 'name' => 'Vietnam', 'dial' => '+84', 'flag' => '🇻🇳', 'language' => 'vi', 'locale' => 'vi_VN'],
            ['iso' => 'WF', 'name' => 'Wallis and Futuna', 'dial' => '+681', 'flag' => '🇼🇫', 'language' => 'fr', 'locale' => 'fr_WF'],
            ['iso' => 'EH', 'name' => 'Western Sahara', 'dial' => '+212', 'flag' => '🇪🇭', 'language' => 'ar', 'locale' => 'ar_EH'],
            ['iso' => 'YE', 'name' => 'Yemen', 'dial' => '+967', 'flag' => '🇾🇪', 'language' => 'ar', 'locale' => 'ar_YE'],
            ['iso' => 'ZM', 'name' => 'Zambia', 'dial' => '+260', 'flag' => '🇿🇲', 'language' => 'en', 'locale' => 'en_ZM'],
            ['iso' => 'ZW', 'name' => 'Zimbabwe', 'dial' => '+263', 'flag' => '🇿🇼', 'language' => 'sn', 'locale' => 'sn_ZW'],
        ];
    }

    /**
     * Return all supported country ISO codes.
     *
     * @return array<int, string>
     */
    public static function isoCodes(): array
    {
        return array_column(self::all(), 'iso');
    }

    /**
     * Determine whether an ISO code exists in the dataset (case-insensitive).
     */
    public static function exists(string|BackedEnum|null $iso): bool
    {
        return self::findByIso($iso) !== null;
    }

    /**
     * Find a country by its ISO 3166-1 alpha-2 code (case-insensitive, O(1)).
     *
     * @return array{iso: string, name: string, dial: string, flag: string, language: string, locale: string}|null
     */
    public static function findByIso(string|BackedEnum|null $iso): ?array
    {
        if ($iso instanceof BackedEnum) {
            $iso = (string) $iso->value;
        }

        if ($iso === null || trim($iso) === '') {
            return null;
        }

        return self::indexByIso()[strtoupper(trim($iso))] ?? null;
    }

    /**
     * Return the display name for an ISO country code.
     */
    public static function name(string|BackedEnum|null $iso): ?string
    {
        return self::findByIso($iso)['name'] ?? null;
    }

    /**
     * Return the international dialing prefix (e.g. '+30') for an ISO country code.
     */
    public static function dial(string|BackedEnum|null $iso): ?string
    {
        return self::findByIso($iso)['dial'] ?? null;
    }

    /**
     * Return the flag emoji for an ISO country code.
     */
    public static function flag(string|BackedEnum|null $iso): ?string
    {
        return self::findByIso($iso)['flag'] ?? null;
    }

    /**
     * Return the primary language code (e.g. 'en') for an ISO country code.
     */
    public static function language(string|BackedEnum|null $iso): ?string
    {
        if ($country = self::findByIso($iso)) {
            return $country['language'];
        }

        if ($iso instanceof BackedEnum) {
            $iso = (string) $iso->value;
        }

        if ($iso && class_exists(Locale::class)) {
            $code = strtoupper(trim($iso));
            if (preg_match('/^[A-Z]{2}$/', $code)) {
                $subtags = Locale::addLikelySubtags('und_' . $code);
                return Locale::getPrimaryLanguage($subtags) ?: null;
            }
        }

        return null;
    }

    /**
     * Return the language_COUNTRY locale (e.g. 'en_US') for an ISO country code.
     */
    public static function locale(string|BackedEnum|null $iso): ?string
    {
        if ($country = self::findByIso($iso)) {
            return $country['locale'];
        }

        $language = self::language($iso);
        if ($iso instanceof BackedEnum) {
            $iso = (string) $iso->value;
        }

        if ($language && $iso) {
            return $language . '_' . strtoupper(trim($iso));
        }

        return null;
    }

    /**
     * Return countries formatted as [name => iso] for select/dropdown components.
     *
     * @return array<string, string>
     */
    public static function toSelectList(): array
    {
        $list = [];
        foreach (self::all() as $country) {
            $list[$country['name']] = $country['iso'];
        }

        return $list;
    }

    /**
     * Return all unique dialing codes (e.g. ['+1', '+30', '+33', ...]).
     *
     * @return array<int, string>
     */
    public static function dialCodes(): array
    {
        return array_keys(self::dialIndex());
    }

    /**
     * Determine whether the given dialing prefix (e.g. '+33' or '33') is known.
     */
    public static function dialExists(?string $dial): bool
    {
        $normalized = self::normalizeDial($dial);
        if ($normalized === null) {
            return false;
        }

        return isset(self::dialIndex()[$normalized]);
    }

    /**
     * Return the anchor ISO country code for a shared dialing prefix, if configured.
     */
    public static function anchorForDial(string $dial): ?string
    {
        $normalized = self::normalizeDial($dial);
        if ($normalized === null) {
            return null;
        }

        return self::SHARED_DIAL_ANCHORS[$normalized] ?? null;
    }

    /**
     * Resolve a dialing prefix or international number (e.g. '+33', '33', '+1684...') to a country entry
     * using longest-prefix match. When multiple countries share the matched dial code, prefers $preferredIso
     * if it shares that dial code, then SHARED_DIAL_ANCHORS, then the first match.
     *
     * @return array{iso: string, name: string, dial: string, flag: string, language: string, locale: string}|null
     */
    public static function findByDial(?string $dialOrNumber, string|BackedEnum|null $preferredIso = null): ?array
    {
        if ($dialOrNumber === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', ltrim(trim($dialOrNumber), '+'));
        if ($digits === '' || $digits === null) {
            return null;
        }

        // Convert leading 00 international prefix if full number was passed
        if (str_starts_with(trim($dialOrNumber), '00') && strlen($digits) > 2) {
            $digits = substr($digits, 2);
        }

        $compact = '+' . $digits;
        $bestDial = null;

        foreach (self::dialIndex() as $dial => $_) {
            if (str_starts_with($compact, $dial)) {
                if ($bestDial === null || strlen($dial) > strlen($bestDial)) {
                    $bestDial = $dial;
                }
            }
        }

        if ($bestDial === null) {
            return null;
        }

        $matches = array_values(array_filter(
            self::all(),
            static fn (array $c): bool => $c['dial'] === $bestDial
        ));

        if ($preferredIso !== null) {
            $preferred = self::findByIso($preferredIso);
            if ($preferred !== null && $preferred['dial'] === $bestDial) {
                return $preferred;
            }
        }

        $anchorIso = self::SHARED_DIAL_ANCHORS[$bestDial] ?? null;
        if ($anchorIso !== null) {
            $anchor = self::findByIso($anchorIso);
            if ($anchor !== null && $anchor['dial'] === $bestDial) {
                return $anchor;
            }
        }

        return $matches[0] ?? null;
    }

    /**
     * Normalize a dial code string like '33', '+33', ' 0033 ' to '+33', or null if non-numeric/empty.
     */
    public static function normalizeDial(?string $dial): ?string
    {
        if ($dial === null) {
            return null;
        }

        $trimmed = trim($dial);
        if ($trimmed === '') {
            return null;
        }

        // Reject strings containing letters or symbols other than leading '+' and spaces/hyphens
        if (! preg_match('/^(?:\+|00)?[\d\s-]+$/', $trimmed)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $trimmed);
        if ($digits === null || $digits === '') {
            return null;
        }

        if (str_starts_with($trimmed, '00')) {
            $digits = substr($digits, 2);
        }

        return $digits !== '' ? '+' . $digits : null;
    }

    /**
     * @return array<string, array{iso: string, name: string, dial: string, flag: string, language: string, locale: string}>
     */
    private static function indexByIso(): array
    {
        if (self::$byIso !== null) {
            return self::$byIso;
        }

        $map = [];
        foreach (self::all() as $country) {
            $map[$country['iso']] = $country;
        }

        return self::$byIso = $map;
    }

    /**
     * @return array<string, true>
     */
    private static function dialIndex(): array
    {
        if (self::$dialMap !== null) {
            return self::$dialMap;
        }

        $map = [];
        foreach (self::all() as $country) {
            if ($country['dial'] !== '') {
                $map[$country['dial']] = true;
            }
        }

        return self::$dialMap = $map;
    }
}
