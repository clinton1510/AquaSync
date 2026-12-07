<?php
if(!isset($u) || $u['role']!=='customer'){http_response_code(403);exit;}
$water=one('SELECT water_level,updated_at FROM customer_water_levels WHERE customer_id=?',[$u['id']]);
?>
<div class="card"><div class="card-body">
 <h2 class="h5">My container water level</h2>
 <p>How much water is left in your container? Your assigned rider can see your latest update during an active delivery.</p>
 <?php if($water): ?>
 <p><strong><?=e($water['water_level'])?>% remaining</strong> <span class="small muted">Updated <?=e($water['updated_at'])?></span></p>
 <progress value="<?=(int)$water['water_level']?>" max="100" aria-label="Water remaining" style="width:100%;height:24px"></progress>
 <?php if((int)$water['water_level']<=25): ?><div class="alert alert-warning mt-3">Low water supply. <a href="?page=order">Order a refill</a> before you run out.</div><?php endif; ?>
 <?php else: ?><p class="muted">No water level shared yet.</p><?php endif; ?>
 <?php form_start('water_level'); ?>
 <label class="form-label" for="water-level">Choose the closest level</label>
 <select class="form-select mb-3" id="water-level" name="water_level" required>
  <option value="">Select water remaining</option>
  <?php $levels=[0=>'Empty - needs refill',25=>'Low - about one quarter',50=>'Half full',75=>'About three quarters',100=>'Full'];
  if($water && !isset($levels[(int)$water['water_level']]))$levels[(int)$water['water_level']]='Current level';
  ksort($levels);foreach($levels as $value=>$label): ?>
  <option value="<?=$value?>" <?=$water && (int)$water['water_level']===$value?'selected':''?>><?=$value?>% - <?=e($label)?></option>
  <?php endforeach; ?>
 </select>
 <?php form_end('Save water level'); ?>
 <p class="small muted mt-2 mb-0">Update this whenever your water level changes. To request a refill, <a href="?page=order">place an order</a>.</p>
</div></div>
