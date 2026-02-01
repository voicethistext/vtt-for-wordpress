<?php
use Jeffreyvr\VTTForWordpress\Client\Api;
$baseUrl = Api::getBaseUrl();
?>
<a href="<?php echo esc_url($baseUrl); ?>/audio-generations/<?php echo esc_attr($generationId); ?>" target="_blank" class="button" style="display: inline-flex; gap: 4px; align-items: center;">
    View in VoiceThisText
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 14px;">
      <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
    </svg>
</a>
