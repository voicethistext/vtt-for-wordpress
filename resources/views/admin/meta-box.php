<?php if (! empty($generationId)) { ?>
    <?php echo \Jeffreyvr\VTTForWordpress\Actions\RegenerateAudioGeneration::init()->render(); ?>
<?php } else { ?>
    <?php echo \Jeffreyvr\VTTForWordpress\Actions\GenerateAudioGeneration::init()->render(); ?>
<?php } ?>
