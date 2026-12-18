<?php
/**
 * The fields of the form that posts or edits a notice.
 *
 * @var string $title
 * @var string $body
 * @var list<int> $shopIds The shops checked
 * @var list<array{shopId: int, shopName: string}> $shops
 * @var string $legend
 */
?>
        <label>題名 <input type="text" name="title"<?php if ($title !== ''): ?> value="{{h $title }}"<?php endif ?> class="title" maxlength="50" required></label>
        <label>本文 <textarea name="body" class="body" maxlength="1000" rows="5" required>{{h $body }}</textarea></label>
        <fieldset>
          <legend>{{h $legend }}</legend>
          <?php foreach ($shops as $shop): ?>
          <label class="shopName"><input type="checkbox" name="shopIds[]" value="{{h $shop['shopId'] }}" class="shopIds"<?= in_array($shop['shopId'], $shopIds, true) ? ' checked' : '' ?>> {{h $shop['shopName'] }}</label>
          <?php endforeach ?>
        </fieldset>
