<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<div class="modal clothing-modal" id="clothingModal" role="dialog" aria-modal="true" aria-labelledby="clothingTitle" aria-hidden="true" inert>
  <div class="modal-card clothing-dialog">
    <button class="modal-close" type="button" data-close-panel aria-label="Đóng chọn quần áo">✕</button>
    <span class="section-kicker">MẶC ĐẸP CHO DỊP CỦA BẠN</span>
    <h3 id="clothingTitle">Thuê quần áo</h3>
    <p class="clothing-intro">Chọn size, thời gian và ngày nhận. Lịch trống được kiểm tra trước khi đặt thuê.</p>
    <div class="clothing-picker-section"><h4>01 <span>Size phù hợp</span></h4><div class="clothing-sizes" id="clothingSizes" role="group" aria-label="Chọn size"></div></div>
    <div class="clothing-picker-section"><h4>02 <span>Thời gian thuê</span></h4><div class="clothing-plans" id="clothingPlans" role="group" aria-label="Chọn thời gian thuê"></div></div>
    <div class="clothing-dates">
      <label><span id="clothingPickupLabel">Ngày nhận đồ</span><input type="date" id="clothingPickup" required></label>
      <label>Ngày trả đồ<input type="date" id="clothingReturn" readonly aria-describedby="clothingDateHint"></label>
    </div>
    <p class="clothing-hint" id="clothingDateHint">Ngày trả tự tính từ ngày nhận và số ngày thuê.</p>
    <div class="clothing-costs"><div><span>Tiền thuê</span><strong id="clothingRent">—</strong></div><div><span>Tiền cọc</span><strong id="clothingDeposit">—</strong></div><div class="clothing-cost-total"><span>Tạm tính</span><strong id="clothingTotal">—</strong></div></div>
    <p class="clothing-feedback" id="clothingFeedback" aria-live="polite">Đang tải thông tin…</p>
    <button type="button" class="btn btn-primary" id="clothingConfirm" disabled>Thêm lượt thuê vào giỏ <span>↗</span></button>
  </div>
</div>
