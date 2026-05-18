<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_authentication();
handle_portal_action();

$role = current_role();
$profile = current_profile();
$page = (string) ($_GET['page'] ?? role_default_page($role));
$applicationId = (int) ($_GET['application_id'] ?? 0);
$notifications = fetch_portal_notifications();
$applications = $role === 'student' ? fetch_student_applications() : fetch_staff_applications();
$selectedApplication = $applicationId > 0 ? find_application_by_id($applicationId) : ($applications[0] ?? null);

if ($role === 'student' && !$selectedApplication && in_array($page, ['student-detail', 'student-payment', 'student-receipt', 'student-pickup'], true)) {
    $page = 'student-overview';
}

$title = portal_page_title($role, $page);
render_portal_shell_start($role, $page, $title, $profile);

if ($role === 'student') {
    switch ($page) {
        case 'student-apply':
            ?>
            <div class="module-grid">
              <section class="module-card">
                <div class="module-card__header">Replacement Application Form</div>
                <div class="module-card__body">
                  <form class="form-grid" method="post" action="<?= html_escape(frontend_url('administration.php', ['page' => 'student-apply'])) ?>" enctype="multipart/form-data" data-api-action>
                    <input type="hidden" name="action" value="student_submit_application">
                    <input type="hidden" name="redirect_to" value="<?= html_escape(frontend_url('administration.php', ['page' => 'student-overview'])) ?>">
                    <div class="meta-list">
                      <div><strong>Student Name</strong><?= html_escape($profile['display_name'] ?? '') ?></div>
                      <div><strong>Matriculation Number</strong><?= html_escape($profile['matric_number'] ?? '') ?></div>
                      <div><strong>Programme</strong><?= html_escape($profile['programme_name'] ?? 'Not available') ?></div>
                      <div><strong>Entry Year</strong><?= html_escape($profile['entry_year'] ?? '200') ?></div>
                    </div>
                    <div class="form-row">
                      <label for="application_type">Reason For Replacement</label>
                      <select id="application_type" name="application_type" required>
                        <option value="">Select reason</option>
                        <option value="lost_stolen">Lost / Stolen</option>
                        <option value="damaged">Damaged</option>
                      </select>
                    </div>
                    <div class="form-row">
                      <label for="document_type">Supporting Document Type</label>
                      <input id="document_type" name="document_type" type="text" placeholder="Police Report, Affidavit, Damage Note">
                    </div>
                    <div class="form-row">
                      <label for="passport_photo">Passport Photograph</label>
                      <input id="passport_photo" name="passport_photo" type="file" accept=".jpg,.jpeg,.png" required data-preview-input>
                    </div>
                    <div class="form-row">
                      <label for="supporting_document">Supporting Document</label>
                      <input id="supporting_document" name="supporting_document" type="file" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <div class="form-row">
                      <label>Preview</label>
                      <div class="photo-preview" data-preview-target><span>No file selected</span></div>
                    </div>
                    <div class="inline-note">
                      Uploaded files are sent to the backend upload endpoint and persisted through the database-backed API workflow.
                    </div>
                    <div class="button-row">
                      <button class="legacy-button" type="submit">Submit Application</button>
                      <a class="ghost-button" href="<?= html_escape(frontend_url('administration.php', ['page' => 'student-overview'])) ?>">Cancel</a>
                    </div>
                  </form>
                  <script>
                    document.getElementById('application_type').addEventListener('change', function () {
                      const docTypeInput = document.getElementById('document_type');
                      const map = {
                        'damaged':     'Affidavit',
                        'lost_stolen': 'Police Report',
                      };
                      docTypeInput.value = map[this.value] || '';
                    });
                  </script>
                </div>
              </section>
              <?php render_notification_panel($notifications); ?>
            </div>
            <?php
            break;

        case 'student-detail':
            ?>
            <div class="application-columns">
              <section class="module-card">
                <div class="module-card__header">Application Snapshot</div>
                <div class="module-card__body">
                  <?php if ($selectedApplication): ?>
                    <div class="summary-grid">
                      <div class="summary-box">
                        <div class="summary-box__label">Reference</div>
                        <div class="summary-box__value summary-box__value--small"><?= html_escape($selectedApplication['reference_number'] ?? '') ?></div>
                      </div>
                      <div class="summary-box">
                        <div class="summary-box__label">Status</div>
                        <div class="summary-box__value summary-box__value--small"><?php render_status_pill((string) ($selectedApplication['status'] ?? 'submitted')); ?></div>
                      </div>
                    </div>
                    
                    <div class="meta-list" style="margin-top: 18px;">
                      <div>
                        <strong>Supporting Document</strong>
                        <?php if (!empty($selectedApplication['document_path'])): ?>
                            <a href="<?= html_escape($selectedApplication['document_path']) ?>" download class="legacy-link" target="_blank" style="color: blue; text-decoration: underline;">Download Attachment</a>
                        <?php else: ?>
                            <?= html_escape($selectedApplication['document_type'] ?? 'Not provided') ?>
                        <?php endif; ?>
                      </div>
                    </div>

                    <?php if (($selectedApplication['rejection_reason'] ?? '') !== ''): ?>
                      <div class="timeline-item" style="margin-top: 18px;">
                        <div class="timeline-item__title" style="color: red;">Rejection Feedback</div>
                        <div class="timeline-item__body"><?= html_escape($selectedApplication['rejection_reason']) ?></div>
                      </div>
                    <?php endif; ?>

                    <div class="button-row" style="margin-top: 18px;">
                      <?php if (in_array($selectedApplication['status'] ?? '', ['submitted', 'awaiting_payment'], true)): ?>
                        <form method="post" action="<?= html_escape(frontend_url('administration.php', ['page' => 'student-overview'])) ?>" style="display:inline;">
                          <input type="hidden" name="action" value="student_cancel_application">
                          <input type="hidden" name="application_id" value="<?= (int) $selectedApplication['application_id'] ?>">
                          <button class="legacy-button" style="background-color: #d9534f;" type="submit" onclick="return confirm('Are you sure you want to cancel this request?');">Cancel Request</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  <?php else: ?>
                    <div class="empty-state">Application not found.</div>
                  <?php endif; ?>
                </div>
              </section>
              <section class="module-card">
                <div class="module-card__header">Workflow Timeline</div>
                <div class="module-card__body">
                  <div class="timeline">
                    <?php
                    $stages = [
                        'submitted' => 'Application submitted and waiting for Student Affairs.',
                        'awaiting_payment' => 'Review completed. Payment is now expected from the student.',
                        'paid' => 'Payment confirmed. CSIS can start production.',
                        'ready_for_pickup' => 'Card is ready. Pickup schedule has been set.',
                        'acknowledged' => 'Student has acknowledged collection.',
                        'closed' => 'Case has been closed by CSIS.',
                    ];
                    $currentStatus = $selectedApplication['status'] ?? '';

                    foreach ($stages as $stageKey => $stageBody):
                    ?>
                      <div class="timeline-item">
                        <div class="timeline-item__title"><?= html_escape(portal_status_label($stageKey)) ?></div>
                        <div class="timeline-item__body"><?= html_escape($stageBody) ?></div>
                        <div class="timeline-item__time"><?= $currentStatus === $stageKey ? 'Current stage' : 'Waiting' ?></div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </section>
            </div>
            <?php
            break;

        case 'student-payment':
            $paymentApplication = $selectedApplication ?? ($applications[0] ?? null);
            $approvedFee = (float) ($paymentApplication['approved_fee'] ?? 0);
            $charge = 1500;
            ?>
            <section class="payment-panel">
              <div class="payment-panel__title">
                Make Payment <a href="<?= html_escape(frontend_url('administration.php', ['page' => 'student-receipt', 'application_id' => (int) ($paymentApplication['application_id'] ?? 0)])) ?>">Click to view statement of account</a>
              </div>
              <div class="payment-section">
                <div class="payment-section__heading">Account Summary</div>
                <table class="legacy-table">
                  <tr><th class="table-title" colspan="7">Account Summary</th></tr>
                  <tr>
                    <th>B/F</th>
                    <th>School Fees</th>
                    <th>Other Charges</th>
                    <th>TotalBill</th>
                    <th>TotalPaid</th>
                    <th>TotalRefund</th>
                    <th>Balance</th>
                  </tr>
                  <tr>
                    <td>25,945</td>
                    <td>1,656,331</td>
                    <td>41,500</td>
                    <td>1,697,831</td>
                    <td>1,725,276</td>
                    <td>0</td>
                    <td>-1,500</td>
                  </tr>
                </table>
              </div>
              <form method="post" action="<?= html_escape(frontend_url('administration.php', ['page' => 'student-payment', 'application_id' => (int) ($paymentApplication['application_id'] ?? 0)])) ?>" data-api-action>
                <input type="hidden" name="action" value="student_record_payment">
                <input type="hidden" name="application_id" value="<?= (int) ($paymentApplication['application_id'] ?? 0) ?>">
                <input type="hidden" name="fee_amount" value="<?= html_escape((string) $approvedFee) ?>">
                <input type="hidden" name="redirect_to" value="<?= html_escape(frontend_url('administration.php', ['page' => 'student-payment', 'application_id' => (int) ($paymentApplication['application_id'] ?? 0)])) ?>">
                <div class="payment-section">
                  <div class="payment-section__heading">Select Payment Option</div>
                  <div class="payment-options">
                    <label><input type="radio" name="payment_method" value="cupin" checked> CUPIN <span class="brand-chip"><span class="brand-mark brand-mark--green"></span>CUPIN</span></label>
                    <label><input type="radio" name="payment_method" value="paystack_card"> Paystack Card <span class="brand-chip"><span class="brand-mark"></span>paystack</span></label>
                    <label><input type="radio" name="payment_method" value="paystack_others"> Paystack Others <span class="brand-chip"><span class="brand-mark"></span>paystack</span></label>
                  </div>
                </div>
                <div class="payment-section">
                  <div class="payment-section__heading">Enter Payment</div>
                  <div class="payment-form-grid">
                    <label for="display_amount">Enter Amount:</label>
                    <input id="display_amount" type="text" value="<?= html_escape(number_format($approvedFee, 0)) ?>" readonly>
                    <label for="charge_amount">Transaction Charge:</label>
                    <input id="charge_amount" type="text" value="<?= html_escape((string) $charge) ?>" readonly>
                    <label for="actual_amount">Total Actual Fee to Pay:</label>
                    <input id="actual_amount" type="text" value="<?= html_escape(number_format($approvedFee + $charge, 0)) ?>" readonly>
                  </div>
                  <div class="payment-cta">
                    <button class="legacy-button" type="submit">Proceed&gt;&gt;</button>
                  </div>
                </div>
              </form>
            </section>
            <div class="footer-caption">Copyright Covenant University, 2018</div>
            <?php
            break;

        case 'student-receipt':
            $receiptApplication = $selectedApplication ?? ($applications[0] ?? null);
            $receiptPayment = $receiptApplication ? fetch_payment_for_application((int) $receiptApplication['application_id']) : null;
            ?>
            <div class="receipt-shell">
              <section class="receipt-card">
                <div class="receipt-card__top">
                  <span>Payment History</span>
                  <span>PRINT</span>
                </div>
                <div class="receipt-card__body">
                  <div class="receipt-identity">
                    <h2><?= html_escape($profile['display_name'] ?? '') ?></h2>
                    <div class="receipt-meta">
                      <div><strong>Registration Number</strong><?= html_escape((string) ($profile['reg_number'] ?? '')) ?></div>
                      <div><strong>Matriculation Number</strong><?= html_escape($profile['matric_number'] ?? '') ?></div>
                      <div><strong>Entry Year</strong><?= html_escape($profile['entry_year'] ?? '') ?></div>
                      <div><strong>Sex</strong><?= html_escape($profile['gender'] ?? 'Female') ?></div>
                    </div>
                  </div>
                  <table class="receipt-table">
                    <thead>
                      <tr>
                        <th>SN</th>
                        <th>Purpose</th>
                        <th>Transaction Number</th>
                        <th>Amount</th>
                        <th>Date Paid</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>1</td>
                        <td>SCHOOL FEES</td>
                        <td><?= html_escape($receiptPayment['gateway_transaction_id'] ?? 'Pending') ?></td>
                        <td><?= html_escape(format_portal_currency($receiptPayment['fee_amount'] ?? 0)) ?></td>
                        <td><?= html_escape(format_portal_datetime($receiptPayment['paid_at'] ?? null)) ?></td>
                      </tr>
                      <tr>
                        <td>2</td>
                        <td>ID CARD REPLACEMENT</td>
                        <td><?= html_escape($receiptPayment['receipt_number'] ?? 'Pending') ?></td>
                        <td><?= html_escape(format_portal_currency(((float) ($receiptApplication['approved_fee'] ?? 0)) + ($receiptPayment ? 1500 : 0))) ?></td>
                        <td><?= html_escape(format_portal_datetime($receiptPayment['paid_at'] ?? null)) ?></td>
                      </tr>
                      <tr>
                        <td></td>
                        <td colspan="2" style="text-align:right;">Total Payment Made:</td>
                        <td><?= html_escape(format_portal_currency(((float) ($receiptPayment['fee_amount'] ?? 0)) + (((float) ($receiptApplication['approved_fee'] ?? 0)) + ($receiptPayment ? 1500 : 0)))) ?></td>
                        <td></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </section>
            </div>
            <?php
            break;

        case 'student-pickup':
            ?>
            <div class="module-grid">
              <section class="module-card">
                <div class="module-card__header">Pickup & Acknowledgement</div>
                <div class="module-card__body">
                  <p style="color: #d9534f; font-weight: bold; margin-bottom: 15px;">
                    Please only acknowledge after you have physically received your new ID card.
                  </p>
                  
                  <?php if (($selectedApplication['status'] ?? '') === 'ready_for_pickup'): ?>
                      <form method="post" action="<?= html_escape(frontend_url('administration.php', ['page' => 'student-overview'])) ?>">
                        <input type="hidden" name="action" value="student_acknowledge_pickup">
                        <input type="hidden" name="application_id" value="<?= (int) $selectedApplication['application_id'] ?>">
                        <button class="legacy-button" type="submit">Acknowledge Receipt</button>
                      </form>
                  <?php else: ?>
                      <button class="legacy-button" disabled style="opacity: 0.5; cursor: not-allowed;">Acknowledge Receipt</button>
                      <div class="inline-note" style="margin-top: 10px;">
                        Awaiting "Ready for Pickup" status. Current status: <strong><?= html_escape(portal_status_label((string) ($selectedApplication['status'] ?? 'Pending'))) ?></strong>
                      </div>
                  <?php endif; ?>
                </div>
              </section>
              <?php render_notification_panel($notifications); ?>
            </div>
            <?php
            break;

        case 'out-of-scope':
            ?>
            <div class="out-of-scope">
              <h2>Out of Scope</h2>
              <p>The requested portal area is not part of the current ID card replacement module build.</p>
              <p>This placeholder is intentional so the screenshot-driven shell stays intact while unrelated modules remain untouched.</p>
            </div>
            <?php
            break;

        case 'student-overview':
        default:
            $latestApplication = $applications[0] ?? null;
            ?>
            <div class="module-grid">
              <section class="module-card">
                <div class="module-card__header">Student ID Card Replacement</div>
                <div class="module-card__body">
                  <div class="summary-grid">
                    <div class="summary-box">
                      <div class="summary-box__label">Current Status</div>
                      <div class="summary-box__value summary-box__value--small">
                        <?php if ($latestApplication): ?>
                          <?php render_status_pill((string) ($latestApplication['status'] ?? 'submitted')); ?>
                        <?php else: ?>
                          No Active Request
                        <?php endif; ?>
                      </div>
                    </div>
                    <div class="summary-box">
                      <div class="summary-box__label">Reference Number</div>
                      <div class="summary-box__value summary-box__value--small"><?= html_escape($latestApplication['reference_number'] ?? 'Pending') ?></div>
                    </div>
                    <div class="summary-box">
                      <div class="summary-box__label">Programme</div>
                      <div class="summary-box__value summary-box__value--small"><?= html_escape($profile['programme_name'] ?? 'Not available') ?></div>
                    </div>
                    <div class="summary-box">
                      <div class="summary-box__label">Notifications</div>
                      <div class="summary-box__value"><?= count($notifications) ?></div>
                    </div>
                  </div>
                  <div class="meta-list" style="margin-top: 18px;">
                    <div><strong>Student Name</strong><?= html_escape($profile['display_name'] ?? '') ?></div>
                    <div><strong>Matriculation Number</strong><?= html_escape($profile['matric_number'] ?? '') ?></div>
                    <div><strong>Email</strong><?= html_escape($profile['email'] ?? '') ?></div>
                    <div><strong>Entry Year</strong><?= html_escape($profile['entry_year'] ?? '') ?></div>
                  </div>
                  <?php
                  $hasActiveApplication = $latestApplication && !in_array($latestApplication['status'] ?? '', ['closed', 'cancelled', 'rejected']);
                  ?>
                  <div class="button-row" style="margin-top: 18px;">
                      <?php if ($hasActiveApplication): ?>
                          <span class="legacy-button" style="opacity:0.45; cursor:not-allowed; pointer-events:none;">Apply For Replacement</span>
                          <a class="ghost-button" href="<?= html_escape(frontend_url('administration.php', ['page' => 'student-detail', 'application_id' => (int) $latestApplication['application_id']])) ?>">View Current Request</a>
                          <a class="ghost-button" href="<?= html_escape(frontend_url('administration.php', ['page' => 'student-pickup', 'application_id' => (int) $latestApplication['application_id']])) ?>">Pickup Status</a>
                      <?php else: ?>
                          <a class="legacy-button" href="<?= html_escape(frontend_url('administration.php', ['page' => 'student-apply'])) ?>">Apply For Replacement</a>
                          <span class="ghost-button" style="opacity:0.45; cursor:not-allowed; pointer-events:none;">View Current Request</span>
                          <span class="ghost-button" style="opacity:0.45; cursor:not-allowed; pointer-events:none;">Pickup Status</span>
                      <?php endif; ?>
                  </div>
              </section>
              <section>
                <?php render_notification_panel($notifications); ?>
                <section class="module-card" style="margin-top: 18px;">
                  <div class="module-card__header">Application History</div>
                  <div class="module-card__body">
                    <?php if ($applications === []): ?>
                      <div class="empty-state">No application history yet.</div>
                    <?php else: ?>
                      <div class="queue-list" data-student-application-history>
                        <?php foreach ($applications as $application): ?>
                          <div class="queue-item">
                            <div class="queue-item__title"><?= html_escape($application['reference_number'] ?? '') ?></div>
                            <div class="queue-item__body">
                              <?= html_escape(portal_status_label((string) ($application['application_type'] ?? ''))) ?> |
                              <?= html_escape(format_portal_datetime($application['submitted_at'] ?? null)) ?>
                            </div>
                            <div style="margin-top: 8px;"><?php render_status_pill((string) ($application['status'] ?? 'submitted')); ?></div>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </section>
              </section>
            </div>
            <?php
            break;
    }
} elseif ($role === 'student_affairs') {
    if ($page === 'out-of-scope') {
        ?>
        <div class="out-of-scope">
          <h2>Out of Scope</h2>
          <p>The selected Student Affairs menu item is intentionally outside this ID card replacement module.</p>
          <p>This placeholder keeps the Covenant-style shell intact while the core review workflow remains fully implemented.</p>
        </div>
        <?php
        render_portal_shell_end();
        return;
    }

    $reviewApplications = fetch_staff_applications(['status' => 'submitted']);
    $selectedApplication = $applicationId > 0 ? find_application_by_id($applicationId) : ($reviewApplications[0] ?? null);
    ?>
    <div class="application-columns">
      <section class="module-card">
        <div class="module-card__header">Pending Applications</div>
        <div class="module-card__body">
          <?php if ($reviewApplications === []): ?>
            <div class="empty-state">No submitted applications are waiting for review.</div>
          <?php else: ?>
            <div class="queue-list" data-review-queue>
              <?php foreach ($reviewApplications as $application): ?>
                <a class="queue-item" href="<?= html_escape(frontend_url('administration.php', ['page' => 'review-dashboard', 'application_id' => (int) $application['application_id']])) ?>">
                  <div class="queue-item__title"><?= html_escape(trim((string) (($application['student']['user']['first_name'] ?? '') . ' ' . ($application['student']['user']['last_name'] ?? '')))) ?></div>
                  <div class="queue-item__body">
                    <?= html_escape($application['student']['matric_number'] ?? '') ?> |
                    <?= html_escape(portal_status_label((string) ($application['application_type'] ?? ''))) ?> |
                    <?= html_escape(format_portal_datetime($application['submitted_at'] ?? null)) ?>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>
      <section class="module-card">
        <div class="module-card__header">Application Review</div>
        <div class="module-card__body">
          <?php if ($selectedApplication): ?>
            <div class="meta-list">
              <div><strong>Student</strong><?= html_escape(trim((string) (($selectedApplication['student']['user']['first_name'] ?? '') . ' ' . ($selectedApplication['student']['user']['last_name'] ?? '')))) ?></div>
              <div><strong>Matric Number</strong><?= html_escape($selectedApplication['student']['matric_number'] ?? '') ?></div>
              <div><strong>Programme</strong><?= html_escape($selectedApplication['student']['programme']['programme_name'] ?? 'N/A') ?></div>

              <div>
                <strong>Supporting Document</strong>
                <?php if (!empty($selectedApplication['document_path'])): ?>
                    <a href="<?= html_escape($selectedApplication['document_path']) ?>" download target="_blank" style="color: blue; text-decoration: underline;">View Uploaded Document</a>
                <?php else: ?>
                    Not provided
                <?php endif; ?>
              </div>
              <div><strong>Submitted</strong><?= html_escape(format_portal_datetime($selectedApplication['submitted_at'] ?? null)) ?></div>
            </div>
            <?php
            $registeredPhotoPath = $selectedApplication['student']['user']['photo_path'] ?? '';
            $uploadedPhotoPath   = $selectedApplication['photo_path'] ?? '';
            $apiBase             = rtrim(backend_api_base(), '/api');  // strip /api to get storage root
            ?>
            <div class="comparison-grid" style="margin-top: 18px;">
              <div class="comparison-card">
                <div class="comparison-card__photo" style="overflow:hidden; padding:0;">
                  <?php if ($registeredPhotoPath): ?>
                    <img src="<?= html_escape($apiBase . '/' . ltrim($registeredPhotoPath, '/')) ?>"
                         alt="Registered Photo" style="width:100%;height:100%;object-fit:cover;">
                  <?php else: ?>
                    <span style="color:#7a7a7a; font-size:12px;">No registered photo</span>
                  <?php endif; ?>
                </div>
                <div class="inline-note">Registered Photo</div>
              </div>
              <div class="comparison-card">
                <div class="comparison-card__photo" style="overflow:hidden; padding:0;">
                  <?php if ($uploadedPhotoPath): ?>
                    <img src="<?= html_escape($apiBase . '/' . ltrim($uploadedPhotoPath, '/')) ?>"
                         alt="Uploaded Photo" style="width:100%;height:100%;object-fit:cover;">
                  <?php else: ?>
                    <span style="color:#7a7a7a; font-size:12px;">No uploaded photo</span>
                  <?php endif; ?>
                </div>
                <div class="inline-note">Submitted Photo</div>
              </div>
            </div>
            <div class="timeline-item" style="margin-top: 18px;">
              <div class="timeline-item__title">Supporting Documents</div>
              <div class="timeline-item__body"><?= html_escape(($selectedApplication['document_type'] ?? 'No document') . ' - ' . ($selectedApplication['document_path'] ?? 'Pending')) ?></div>
            </div>
            <div class="timeline-item" style="margin-top: 12px;">
              <div class="timeline-item__title">Student History</div>
              <div class="timeline-item__body">A complete replacement history panel belongs here. In demo mode, this request is treated as the student's current outstanding case.</div>
            </div>
            <div class="application-columns" style="margin-top: 18px;">
              <form class="module-card" method="post" action="<?= html_escape(frontend_url('administration.php', ['page' => 'review-dashboard', 'application_id' => (int) $selectedApplication['application_id']])) ?>" data-api-action>
                <div class="module-card__header">Approve Application</div>
                <div class="module-card__body">
                  <input type="hidden" name="action" value="affairs_approve">
                  <input type="hidden" name="application_id" value="<?= (int) $selectedApplication['application_id'] ?>">
                  <input type="hidden" name="redirect_to" value="<?= html_escape(frontend_url('administration.php', ['page' => 'review-dashboard', 'application_id' => (int) $selectedApplication['application_id']])) ?>">
                  <div class="form-row">
                    <label for="approved_fee">Confirmed Fee</label>
                    <input id="approved_fee" name="approved_fee" type="number" min="0" step="0.01" value="<?= html_escape((string) ($selectedApplication['approved_fee'] ?? '')) ?>" required>
                  </div>
                  <div class="button-row" style="margin-top: 16px;">
                    <button class="legacy-button" type="submit">Approve</button>
                  </div>
                </div>
              </form>
              <form class="module-card" method="post" action="<?= html_escape(frontend_url('administration.php', ['page' => 'review-dashboard', 'application_id' => (int) $selectedApplication['application_id']])) ?>" data-api-action>
                <div class="module-card__header">Reject Application</div>
                <div class="module-card__body">
                  <input type="hidden" name="action" value="affairs_reject">
                  <input type="hidden" name="application_id" value="<?= (int) $selectedApplication['application_id'] ?>">
                  <input type="hidden" name="redirect_to" value="<?= html_escape(frontend_url('administration.php', ['page' => 'review-dashboard', 'application_id' => (int) $selectedApplication['application_id']])) ?>">
                  <div class="form-row form-row--stacked">
                    <label for="rejection_reason">Reason For Rejection</label>
                    <textarea id="rejection_reason" name="rejection_reason" required></textarea>
                  </div>
                  <div class="button-row" style="margin-top: 16px;">
                    <button class="ghost-button" type="submit">Reject</button>
                  </div>
                </div>
              </form>
            </div>
          <?php else: ?>
            <div class="empty-state">Select an application from the review queue.</div>
          <?php endif; ?>
        </div>
      </section>
    </div>
    <?php
} else {
    if ($page === 'out-of-scope') {
        ?>
        <div class="out-of-scope">
          <h2>Out of Scope</h2>
          <p>The selected CSIS menu item is not part of the current replacement-card module delivery.</p>
          <p>The production queue and pickup workflow are implemented, while unrelated pages stay intentionally stubbed.</p>
        </div>
        <?php
        render_portal_shell_end();
        return;
    }

    $productionApplications = fetch_staff_applications(['status' => 'paid']);
    $readyApplications = fetch_staff_applications(['status' => 'ready_for_pickup']);
    $selectedApplication = $applicationId > 0 ? find_application_by_id($applicationId) : ($productionApplications[0] ?? $readyApplications[0] ?? null);
    $printers = fetch_printers();
    $offices = fetch_offices();
    ?>
    <div class="application-columns">
      <section class="module-card">
        <div class="module-card__header">Production Queue</div>
        <div class="module-card__body">
          <?php if ($productionApplications === [] && $readyApplications === []): ?>
            <div class="empty-state">No paid or pickup-ready applications are available.</div>
          <?php else: ?>
            <div class="queue-list" data-production-queue>
              <?php foreach (array_merge($productionApplications, $readyApplications) as $application): ?>
                <a class="queue-item" href="<?= html_escape(frontend_url('administration.php', ['page' => 'production-queue', 'application_id' => (int) $application['application_id']])) ?>">
                  <div class="queue-item__title"><?= html_escape($application['reference_number'] ?? '') ?></div>
                  <div class="queue-item__body">
                    <?= html_escape(trim((string) (($application['student']['user']['first_name'] ?? '') . ' ' . ($application['student']['user']['last_name'] ?? '')))) ?><br>
                    <?= html_escape($application['student']['matric_number'] ?? '') ?>
                  </div>
                  <div style="margin-top: 8px;"><?php render_status_pill((string) ($application['status'] ?? 'paid')); ?></div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <section class="module-card" style="margin-top: 18px;">
            <div class="module-card__header">Available Printers</div>
            <div class="module-card__body">
              <div class="queue-list">
                <?php foreach ($printers as $printer): ?>
                  <div class="queue-item">
                    <div class="queue-item__title"><?= html_escape($printer['printer_name'] ?? '') ?></div>
                    <div class="queue-item__body"><?= html_escape(($printer['location'] ?? '') . ' | ' . ($printer['ip_address'] ?? '')) ?></div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </section>
        </div>
      </section>
      <section class="module-card">
        <div class="module-card__header">Production & Pickup Actions</div>
        <div class="module-card__body">
          <?php if ($selectedApplication): ?>
            <div class="meta-list">
              <div><strong>Reference</strong><?= html_escape($selectedApplication['reference_number'] ?? '') ?></div>
              <div><strong>Student</strong><?= html_escape(trim((string) (($selectedApplication['student']['user']['first_name'] ?? '') . ' ' . ($selectedApplication['student']['user']['last_name'] ?? '')))) ?></div>
              <div><strong>Matric Number</strong><?= html_escape($selectedApplication['student']['matric_number'] ?? '') ?></div>
              <div><strong>Status</strong><?php render_status_pill((string) ($selectedApplication['status'] ?? 'paid')); ?></div>
            </div>

            <?php
            $studentUser    = $selectedApplication['student']['user']  ?? [];
            $studentData    = $selectedApplication['student']          ?? [];
            $entryYear      = (int) ($studentUser['entry_year']        ?? date('Y'));
            $exitYear       = $entryYear + 5;
            $fullName       = trim(($studentUser['first_name'] ?? '') . ' ' . ($studentUser['last_name'] ?? ''));
            $matricNo       = $studentData['matric_number']            ?? '';
            $programme      = $studentData['programme']['programme_name'] 
                           ?? $selectedApplication['student']['programmeData']['programme_name'] 
                           ?? 'N/A';
            $photoUrl       = $selectedApplication['photo_path'] ?? ($studentUser['photo_path'] ?? '');
            $apiStorageBase = rtrim(backend_api_base(), '/api');
            $fullPhotoUrl   = $photoUrl ? $apiStorageBase . '/' . ltrim($photoUrl, '/') : '';
            ?>
            <div style="margin-top:14px;">
              <button class="legacy-button" type="button" onclick="downloadIdCard(
                <?= json_encode($fullName) ?>,
                <?= json_encode($matricNo) ?>,
                <?= json_encode($programme) ?>,
                <?= json_encode($entryYear) ?>,
                <?= json_encode($exitYear) ?>,
                <?= json_encode($fullPhotoUrl) ?>
              )">&#128190; Download ID Card</button>
            </div>
            
            <script>
            function downloadIdCard(name, matric, programme, entryYear, exitYear, photoUrl) {
              const html = `<!DOCTYPE html>
            <html>
            <head>
              <meta charset="utf-8">
              <title>ID Card - ${matric}</title>
              <style>
                @media print { body { margin: 0; } .no-print { display: none; } }
                body { font-family: Arial, sans-serif; background: #e0e0e0; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
                .card {
                  width: 320px; background: linear-gradient(145deg, #0a3d1f, #1a6b3a);
                  border-radius: 14px; color: #fff; overflow: hidden;
                  box-shadow: 0 8px 32px rgba(0,0,0,0.35);
                }
                .card-header { background: rgba(0,0,0,0.3); padding: 12px 16px; display:flex; align-items:center; gap:10px; }
                .card-header-seal { width:36px;height:36px;border-radius:50%;border:2px solid #7a6aa8;background:radial-gradient(circle at 40% 30%,#6db84a,#1a5b2a 65%);display:grid;place-items:center;font-weight:bold;font-size:11px; }
                .card-header-text .uni { font-size:13px; font-weight:bold; letter-spacing:1px; }
                .card-header-text .sub { font-size:9px; letter-spacing:2px; opacity:0.8; }
                .card-body { display: flex; gap: 14px; padding: 16px; align-items: flex-start; }
                .card-photo { width: 90px; height: 110px; border: 2px solid rgba(255,255,255,0.4); border-radius: 6px; object-fit: cover; background: rgba(255,255,255,0.15); flex-shrink:0; display:grid; place-items:center; font-size:11px; color:rgba(255,255,255,0.6); }
                .card-photo img { width:100%;height:100%;object-fit:cover;border-radius:4px; }
                .card-info { flex: 1; }
                .card-info .label { font-size: 8px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.65; margin-top: 10px; }
                .card-info .label:first-child { margin-top: 0; }
                .card-info .value { font-size: 12px; font-weight: bold; margin-top: 2px; }
                .card-footer { background: rgba(0,0,0,0.25); padding: 8px 16px; display:flex; justify-content: space-between; font-size:10px; opacity:0.8; }
                .card-validity { letter-spacing: 0.5px; }
                .btn { margin-top: 24px; padding: 10px 28px; background: #1a6b3a; color: #fff; border: none; border-radius: 6px; font-size: 14px; cursor: pointer; }
              </style>
            </head>
            <body>
              <div class="card">
                <div class="card-header">
                  <div class="card-header-seal">CU</div>
                  <div class="card-header-text">
                    <div class="uni">COVENANT UNIVERSITY</div>
                    <div class="sub">STUDENT IDENTITY CARD</div>
                  </div>
                </div>
                <div class="card-body">
                  <div class="card-photo">
                    ${photoUrl
                      ? `<img src="${photoUrl}" alt="Photo" crossorigin="anonymous">`
                      : 'No Photo'}
                  </div>
                  <div class="card-info">
                    <div class="label">Full Name</div>
                    <div class="value">${name}</div>
                    <div class="label">Matric Number</div>
                    <div class="value">${matric}</div>
                    <div class="label">Programme</div>
                    <div class="value">${programme}</div>
                  </div>
                </div>
                <div class="card-footer">
                  <span class="card-validity">Valid: ${entryYear} &ndash; ${exitYear}</span>
                  <span>CSIS / Registrar</span>
                </div>
              </div>
              <button class="btn no-print" onclick="window.print()">&#128438; Print Card</button>
            </body>
            </html>`;
            
              const win = window.open('', '_blank', 'width=480,height=620');
              win.document.write(html);
              win.document.close();
            }
            </script>
            <?php if (($selectedApplication['status'] ?? '') === 'paid'): ?>
              <form method="post" action="<?= html_escape(frontend_url('administration.php', ['page' => 'production-queue', 'application_id' => (int) $selectedApplication['application_id']])) ?>" style="margin-top: 18px;" data-api-action>
                <input type="hidden" name="action" value="csis_mark_ready">
                <input type="hidden" name="application_id" value="<?= (int) $selectedApplication['application_id'] ?>">
                <input type="hidden" name="redirect_to" value="<?= html_escape(frontend_url('administration.php', ['page' => 'production-queue', 'application_id' => (int) $selectedApplication['application_id']])) ?>">
                <div class="form-grid">
                  <div class="form-row">
                    <label for="pickup_date">Pickup Date</label>
                    <input id="pickup_date" name="pickup_date" type="date" required>
                  </div>
                  <div class="form-row">
                    <label for="time_window_start">Start Time</label>
                    <input id="time_window_start" name="time_window_start" type="time" value="09:00" required>
                  </div>
                  <div class="form-row">
                    <label for="time_window_end">End Time</label>
                    <input id="time_window_end" name="time_window_end" type="time" value="12:00" required>
                  </div>
                  <div class="form-row">
                    <label for="pickup_location">Pickup Location</label>
                    <select id="pickup_location" name="pickup_location" required>
                      <option value="">Select location</option>
                      <?php foreach ($offices as $office): ?>
                        <option value="<?= (int) ($office['office_id'] ?? 0) ?>"><?= html_escape(($office['office_name'] ?? '') . ' - ' . ($office['office_number'] ?? '')) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="form-row form-row--stacked">
                    <label for="collection_instructions">Collection Instructions</label>
                    <textarea id="collection_instructions" name="collection_instructions">Bring your student details slip and damaged card if the application type is damaged.</textarea>
                  </div>
                  <div class="button-row">
                    <button class="legacy-button" type="submit">Mark Ready For Pickup</button>
                  </div>
                </div>
              </form>
            <?php else: ?>
              <div class="timeline-item" style="margin-top: 18px;">
                <div class="timeline-item__title">Pickup Schedule</div>
                <div class="timeline-item__body">
                  <?= html_escape(format_portal_date($selectedApplication['pickupSchedule']['pickup_date'] ?? null)) ?> |
                  <?= html_escape(($selectedApplication['pickupSchedule']['time_window_start'] ?? '') . ' - ' . ($selectedApplication['pickupSchedule']['time_window_end'] ?? '')) ?><br>
                  <?= html_escape(($selectedApplication['pickupSchedule']['office']['office_name'] ?? '') . ' ' . ($selectedApplication['pickupSchedule']['office']['office_number'] ?? '')) ?>
                </div>
              </div>
              <?php if (($selectedApplication['status'] ?? '') === 'acknowledged'): ?>
                <form method="post" action="<?= html_escape(frontend_url('administration.php', ['page' => 'production-queue', 'application_id' => (int) $selectedApplication['application_id']])) ?>" style="margin-top: 18px;" data-api-action>
                  <input type="hidden" name="action" value="csis_close_case">
                  <input type="hidden" name="application_id" value="<?= (int) $selectedApplication['application_id'] ?>">
                  <input type="hidden" name="redirect_to" value="<?= html_escape(frontend_url('administration.php', ['page' => 'production-queue', 'application_id' => (int) $selectedApplication['application_id']])) ?>">
                  <button class="legacy-button" type="submit">Close Application</button>
                </form>
              <?php else: ?>
                <div class="inline-note" style="margin-top: 18px;">
                  This case can be closed only after student acknowledgement is logged. Current status: <?= html_escape(portal_status_label((string) ($selectedApplication['status'] ?? 'ready_for_pickup'))) ?>.
                </div>
              <?php endif; ?>
            <?php endif; ?>
          <?php else: ?>
            <div class="empty-state">Select an application from the production queue.</div>
          <?php endif; ?>
        </div>
      </section>
    </div>
    <?php
}

render_portal_shell_end();
