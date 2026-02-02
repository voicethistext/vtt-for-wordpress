<?php if (! empty($generationId)) { ?>
    <?php echo \VoiceThisText\VttForWordPress\Actions\RegenerateAudioGeneration::init()->render(); ?>
<?php } else { ?>
    <?php echo \VoiceThisText\VttForWordPress\Actions\GenerateAudioGeneration::init()->render(); ?>
<?php } ?>
