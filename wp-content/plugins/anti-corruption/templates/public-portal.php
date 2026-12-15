<?php
/**
 * Public Portal template (rendered by [tms_public_portal] shortcode)
 *
 * @var array $sectors Sector label map.
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?>
<div class="tms-public-portal">

    <div class="tms-portal-heading">
        <span class="tms-portal-heading-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" focusable="false"><path d="M12 2.8 20 6v5.1c0 5-3.4 8.5-8 10.1-4.6-1.6-8-5.1-8-10.1V6l8-3.2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m8.4 12.1 2.3 2.3 4.9-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </span>
        <div>
            <h3><span data-anre-english="Your report, your next step" data-anre-amharic="የእርስዎ ሪፖርት፣ ቀጣዩ እርምጃዎ">Your report, your next step</span></h3>
            <p><span data-anre-english="Submit a new concern or securely check an existing submission with its tracking code." data-anre-amharic="አዲስ ጉዳይ ያቅርቡ ወይም የክትትል ኮዱን በመጠቀም ያስገቡትን ሪፖርት ይፈትሹ።">Submit a new concern or check an existing submission with its tracking code.</span></p>
        </div>
    </div>

    <div class="tms-tab-list" role="tablist" aria-label="Report options" data-anre-aria-english="Report options" data-anre-aria-amharic="የሪፖርት አማራጮች">
        <button type="button" id="tms-tab-submit" class="tms-tab-btn tms-tab-active" role="tab" aria-selected="true" aria-controls="tms-panel-submit" tabindex="0">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <span data-anre-english="Submit a report" data-anre-amharic="አዲስ ጥቆማ ያስገቡ">Submit a report</span>
        </button>
        <button type="button" id="tms-tab-track" class="tms-tab-btn" role="tab" aria-selected="false" aria-controls="tms-panel-track" tabindex="-1">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3" stroke="currentColor" stroke-width="1.8"/><path d="m15.4 15.4 4.3 4.3M8 10.8h5.6M10.8 8v5.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            <span data-anre-english="Track a report" data-anre-amharic="ጥቆማዎን ይከታተሉ">Track a report</span>
        </button>
    </div>

    <div id="tms-success" class="tms-success-box" role="status" aria-live="polite" hidden>
        <div style="display:inline-flex; align-items:center; justify-content:center; width:56px; height:56px; background:#22c55e; border-radius:50%; margin-bottom:16px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13l4 4L19 7"/></svg>
        </div>
        <h3 style="font-size:20px; font-weight:700; color:#166534; margin-bottom:8px;"><?php esc_html_e( 'ጥቆማዎ በተሳካ ሁኔታ ተመዝግቧል!', 'tip-management-system' ); ?></h3>
        <p style="color:#15803d; margin-bottom:16px;"><?php esc_html_e( 'የመከታተል ኮድዎ ይህን ነው። ለመከታተል ያስቀምጡት፦', 'tip-management-system' ); ?></p>
        <div id="tms-tracking-code" style="display:inline-block; background:#fff; border:2px solid #22c55e; border-radius:12px; padding:16px 32px; font-size:24px; font-weight:700; color:#166534; font-family:monospace; letter-spacing:2px;"></div>
    </div>

    <!-- Submit Form -->
    <div id="tms-panel-submit" class="tms-panel" role="tabpanel" aria-labelledby="tms-tab-submit" tabindex="0">
        <div class="tms-card">
            <div class="tms-panel-heading">
                <span class="tms-panel-step">01</span>
                <div>
                    <h3><span data-anre-english="Submit a new report" data-anre-amharic="አዲስ ጥቆማ ያስገቡ">Submit a new report</span></h3>
                    <p><span data-anre-english="Share the details that will help us understand your concern." data-anre-amharic="ጉዳይዎን እንድንረዳ የሚረዱ ዝርዝሮችን ያጋሩ።">Share the details that will help us understand your concern.</span></p>
                </div>
            </div>

            <div id="tms-submit-error" class="tms-error" style="display:none;"></div>

            <form id="tms-submit-form" enctype="multipart/form-data" onsubmit="return tmsSubmitTip(event);">
                <div class="tms-grid-2">
                    <div class="tms-field">
                        <label class="tms-label"><?php esc_html_e( 'ዞን፣ ወረዳ / ከተማ', 'tip-management-system' ); ?> <span style="color:#ef4444;">*</span></label>
                        <input type="text" name="location" required class="tms-input" placeholder="ለምሳሌ፦ አዲስ አበባ፣ አራዳ">
                    </div>
                    <div class="tms-field">
                        <label class="tms-label" for="tms-public-submission-date"><?php esc_html_e( 'Submission date / የቀረበበት ቀን (የኢትዮጵያ ቀን መቁጠሪያ)', 'tip-management-system' ); ?></label>
                        <input id="tms-public-submission-date" type="date" name="submission_date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" class="tms-input">
                    </div>
                </div>
                <div class="tms-field">
                    <label class="tms-label"><?php esc_html_e( 'ጥቆማ የቀረበበት አካል ወይም ግለሰብ', 'tip-management-system' ); ?> <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="accused_entity" required class="tms-input" placeholder="የተከሰሰው አካል ወይም ሰው">
                </div>
                <div class="tms-field">
                    <label class="tms-label"><?php esc_html_e( 'የጥቆማው ዘርፍ', 'tip-management-system' ); ?> <span style="color:#ef4444;">*</span></label>
                    <select name="sector" required class="tms-input">
                        <?php foreach ( $sectors as $val => $label ): ?>
                            <option value="<?php echo esc_attr( $val ); ?>"><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="tms-field" data-tms-other-sector-field hidden>
                    <label class="tms-label"><?php esc_html_e( 'Please specify the sector / እባክዎ ዘርፉን ይግለጹ', 'tip-management-system' ); ?> <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="other_sector" maxlength="255" class="tms-input" autocomplete="off">
                </div>
                <div class="tms-field">
                    <label class="tms-label"><?php esc_html_e( 'የጥቆማው አቤቱታ መግለጫ', 'tip-management-system' ); ?> <span style="color:#ef4444;">*</span></label>
                    <textarea name="description" rows="4" required class="tms-input" style="resize:vertical;" placeholder="የጥቆማውን ዝርዝር እዚህ ይጻፉ..."></textarea>
                </div>
                <div class="tms-field">
                    <label class="tms-label" for="tms-attachment"><?php esc_html_e( 'Optional attachment / አማራጭ አባሪ', 'tip-management-system' ); ?></label>
                    <div class="tms-upload" data-tms-file-picker>
                        <input id="tms-attachment" type="file" name="attachment[]" class="tms-upload-input" accept=".pdf,.jpg,.jpeg,.png,.gif,.txt,.csv,.doc,.docx,.xls,.xlsx" multiple>
                        <label class="tms-upload-dropzone" for="tms-attachment" tabindex="0">
                            <span class="tms-upload-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14.5v3A2.5 2.5 0 0 0 7.5 20h9a2.5 2.5 0 0 0 2.5-2.5v-3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </span>
                            <span class="tms-upload-copy"><strong><?php esc_html_e( 'Drag and drop your files here', 'tip-management-system' ); ?></strong><span><?php esc_html_e( 'or browse from your device', 'tip-management-system' ); ?></span></span>
                            <span class="tms-upload-browse"><?php esc_html_e( 'Choose files', 'tip-management-system' ); ?></span>
                        </label>
                        <div class="tms-upload-meta"><?php esc_html_e( 'Up to 5 files · 10 MB each · PDF, images, TXT, CSV, Word, Excel', 'tip-management-system' ); ?></div>
                        <div class="tms-upload-error" role="alert" hidden></div>
                        <ul class="tms-upload-list" aria-live="polite"></ul>
                    </div>
                </div>
                <button type="submit" id="tms-submit-btn" class="tms-btn-primary">
                    <?php esc_html_e( 'ጥቆማ ያስገቡ / Submit', 'tip-management-system' ); ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Track Form -->
    <div id="tms-panel-track" class="tms-panel" role="tabpanel" aria-labelledby="tms-tab-track" tabindex="0" hidden>
        <div class="tms-card">
            <div class="tms-panel-heading">
                <span class="tms-panel-step">02</span>
                <div>
                    <h3><span data-anre-english="Track your report" data-anre-amharic="ጥቆማዎን ይከታተሉ">Track your report</span></h3>
                    <p><span data-anre-english="Enter the tracking code you received after submitting." data-anre-amharic="ሪፖርትዎን ካስገቡ በኋላ የተሰጠዎትን የክትትል ኮድ ያስገቡ።">Enter the tracking code you received after submitting.</span></p>
                </div>
            </div>

            <div id="tms-track-error" class="tms-error" style="display:none;"></div>

            <form id="tms-track-form" onsubmit="return tmsTrackTip(event);">
                <div class="tms-field">
                    <label class="tms-label" for="tms-track-input"><?php esc_html_e( 'የመከታተል ኮድ / Tracking Code', 'tip-management-system' ); ?></label>
                    <input type="text" name="tracking_code" id="tms-track-input" class="tms-input" placeholder="TIP-A1B2C3" autocomplete="off" autocapitalize="characters" required>
                </div>
                <button type="submit" id="tms-track-btn" class="tms-btn-secondary">
                    <?php esc_html_e( 'ይከታተሉ / Track', 'tip-management-system' ); ?>
                </button>
            </form>

            <div id="tms-track-result" aria-live="polite"></div>
        </div>
    </div>
</div>
