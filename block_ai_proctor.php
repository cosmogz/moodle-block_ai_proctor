<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Block definition for AI Proctor.
 *
 * @package    block_ai_proctor
 * @copyright  2026 Your Name
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * AI Proctor block class.
 */
class block_ai_proctor extends block_base {
    
    /**
     * Initialize the block.
     */
    public function init() {
        $this->title = get_string('pluginname', 'block_ai_proctor');
    }

    public function specialization() {
        if (isset($this->config->title)) {
            $this->title = format_string($this->config->title, true, ['context' => $this->context]);
        } else {
            $this->title = get_string('pluginname', 'block_ai_proctor');
        }
    }

    public function instance_allow_multiple() {
        return false;
    }

    public function applicable_formats() {
        return [
            'course-view' => true,
            'site' => false,
            'mod' => false,
            'my' => false
        ];
    }

    public function has_config() {
        return true;
    }

    public function get_content() {
        global $USER, $COURSE, $CFG, $PAGE;

        if ($this->content !== null) { return $this->content; }
        $this->content = new stdClass();

        if ($COURSE->id == 1) { 
            $this->content->text = ''; 
            return $this->content; 
        }

        $context = context_course::instance($COURSE->id);
        $is_teacher = has_capability('moodle/grade:viewall', $context) || is_siteadmin();
        
        $upload_url = $CFG->wwwroot . '/blocks/ai_proctor/upload_image.php';
        $report_url = $CFG->wwwroot . '/blocks/ai_proctor/report.php?courseid=' . $COURSE->id;
        
        $sesskey = sesskey();
        $course_id = $COURSE->id;
        $verified_key = 'ai_proctor_auth_' . $course_id;
        $count_key = 'ai_proctor_count_' . $course_id;

        ob_start();
?>

<!-- Modern Status Header -->
<div id="proctor-status-bar" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 12px; border-radius: 8px; margin-bottom: 12px; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);">
    <div style="display: flex; justify-content: space-between; align-items: center; color: white;">
        <div style="display: flex; align-items: center; gap: 8px;">
            <div id="status-pulse" style="width: 8px; height: 8px; background: #4ade80; border-radius: 50%; animation: pulse 2s infinite;"></div>
            <span id="header-status" style="font-weight: 600; font-size: 13px;">Active</span>
        </div>
        <div style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 20px; backdrop-filter: blur(10px);">
            <span style="font-size: 11px; opacity: 0.9;">Strikes:</span>
            <span id="header-strikes" style="font-weight: 700; font-size: 14px; margin-left: 4px;">0</span><span style="opacity: 0.7;">/5</span>
        </div>
    </div>
</div>

<?php if ($is_teacher): ?>
    <div style="text-align:center;">
        <form action="<?php echo $report_url; ?>" method="get" target="_blank">
            <input type="hidden" name="courseid" value="<?php echo $course_id; ?>">
            <button type="submit" class="btn" style="width:100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px; border-radius: 8px; font-weight: 600; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3); transition: transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(102, 126, 234, 0.4)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(102, 126, 234, 0.3)';">Command Center</button>
        </form>
    </div>
<?php else: ?>

<?php
$PAGE->requires->js_call_amd('block_ai_proctor/proctor', 'init', [[
    'course_id' => $course_id,
    'sess_key' => $sesskey,
    'upload_url' => $upload_url,
    'verified_key' => $verified_key,
    'count_key' => $count_key,
    'asset_path' => 'https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task',
    'wasm_path' => 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.3/wasm',
    'institution_code' => get_config('block_ai_proctor', 'institution_code') ?: '',
    'analytics_enabled' => (bool)get_config('block_ai_proctor', 'analytics_enabled'),
    'license_server' => 'https://analytics.medwax.com/api/v1/',
], $USER->id]);
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
    
    @keyframes pulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.5; transform: scale(1.2); }
    }
    
    @keyframes slideInUp {
        from { transform: translateY(20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    
    @keyframes shimmer {
        0% { background-position: -1000px 0; }
        100% { background-position: 1000px 0; }
    }

    #click-blocker {
        position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
        background: rgba(15, 23, 42, 0.98);
        backdrop-filter: blur(20px);
        z-index: 99990; display: none; cursor: not-allowed;
        animation: fadeIn 0.3s ease;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    #click-blocker-msg {
        position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white; padding: 40px 50px; 
        font-weight: 700; font-size: 28px; text-align: center;
        border-radius: 20px; 
        box-shadow: 0 25px 50px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.1);
        font-family: 'Inter', sans-serif;
        animation: slideInUp 0.4s ease;
    }
    
    #click-blocker-msg span {
        display: block;
        font-size: 16px; 
        font-weight: 400; 
        margin-top: 12px;
        opacity: 0.95;
    }

    #ai-hud { 
        position: fixed; top: 20px; right: 20px; width: 320px; 
        background: rgba(15, 23, 42, 0.95);
        backdrop-filter: blur(20px);
        color: white; border-radius: 16px; 
        z-index: 99999; padding: 0; 
        border: 1px solid rgba(255,255,255,0.1); 
        font-family: 'Inter', sans-serif;
        box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        animation: slideInUp 0.5s ease;
        overflow: hidden;
    }
    
    #hud-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 16px;
        text-align: center;
        font-weight: 700;
        font-size: 14px;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        border-bottom: 1px solid rgba(255,255,255,0.1);
    }
    
    #hud-content {
        padding: 16px;
    }
    
    .status-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 16px;
    }
    
    .status-card {
        background: rgba(255,255,255,0.05);
        padding: 12px;
        border-radius: 10px;
        border: 1px solid rgba(255,255,255,0.1);
    }
    
    .status-label {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.6;
        margin-bottom: 4px;
    }
    
    .status-value {
        font-size: 20px;
        font-weight: 700;
        color: #4ade80;
    }
    
    #heat-bar-container {
        background: rgba(255,255,255,0.1);
        height: 8px;
        border-radius: 10px;
        overflow: hidden;
        margin: 16px 0;
        position: relative;
    }
    
    #heat-bar { 
        height: 100%; 
        width: 0%; 
        background: linear-gradient(90deg, #4ade80, #22c55e);
        transition: width 0.3s ease, background 0.3s ease;
        border-radius: 10px;
        position: relative;
    }
    
    #heat-bar.warning {
        background: linear-gradient(90deg, #fbbf24, #f59e0b);
    }
    
    #heat-bar.danger {
        background: linear-gradient(90deg, #ef4444, #dc2626);
    }
    
    .metrics-section {
        background: rgba(255,255,255,0.03);
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 12px;
    }
    
    .metric-row {
        display: flex;
        justify-content: space-between;
        padding: 6px 0;
        font-size: 11px;
    }
    
    .metric-label {
        opacity: 0.7;
    }
    
    .metric-value {
        font-weight: 600;
        font-family: 'Courier New', monospace;
        color: #a78bfa;
    }
    
    #violation-log {
        height: 80px; 
        overflow-y: auto; 
        background: rgba(0,0,0,0.3);
        margin-top: 12px; 
        padding: 8px; 
        border-radius: 8px; 
        list-style: none;
        border: 1px solid rgba(255,255,255,0.05);
    }
    
    #violation-log::-webkit-scrollbar {
        width: 4px;
    }
    
    #violation-log::-webkit-scrollbar-track {
        background: rgba(255,255,255,0.05);
        border-radius: 4px;
    }
    
    #violation-log::-webkit-scrollbar-thumb {
        background: rgba(255,255,255,0.2);
        border-radius: 4px;
    }
    
    #violation-log li { 
        padding: 6px 8px;
        margin-bottom: 4px;
        background: rgba(239, 68, 68, 0.1);
        border-left: 3px solid #ef4444;
        border-radius: 4px;
        font-size: 10px;
        animation: slideInUp 0.3s ease;
    }
    
    .log-time {
        color: #a78bfa;
        font-weight: 600;
        margin-right: 8px;
    }
    
    .log-msg {
        color: #fca5a5;
    }
    
    #mini-video-container {
        height: 140px;
        background: #000;
        border-radius: 8px;
        overflow: hidden;
        border: 2px solid rgba(255,255,255,0.1);
        position: relative;
    }
    
    #mini-video-container::after {
        content: 'LIVE';
        position: absolute;
        top: 8px;
        left: 8px;
        background: #ef4444;
        color: white;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.5px;
        z-index: 3;
    }



    #ai-shield { 
        position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; 
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        z-index: 999999; display: flex; flex-direction: column; 
        align-items: center; justify-content: center; 
        font-family: 'Inter', sans-serif;
    }
    
    #shield-icon {
        width: 80px;
        height: 80px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 40px;
        margin-bottom: 24px;
        box-shadow: 0 10px 40px rgba(102, 126, 234, 0.4);
        animation: pulse 2s infinite;
    }
    
    #shield-title {
        font-size: 32px;
        font-weight: 700;
        color: white;
        margin-bottom: 8px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    #shield-status {
        color: #94a3b8;
        font-size: 16px;
        margin-bottom: 32px;
        font-weight: 500;
    }
    
    .big-camera { 
        width: 480px; 
        height: 360px; 
        margin: 0 auto; 
        background: #000; 
        border-radius: 16px; 
        border: 3px solid rgba(255,255,255,0.1); 
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(0,0,0,0.5);
        position: relative;
    }
    
    .big-camera::after {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        border-radius: 16px;
        background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        pointer-events: none;
    }
    
    video { 
        width: 100%; 
        height: 100%; 
        object-fit: cover; 
        transform: scaleX(-1); 
    }
    
    .shield-footer {
        margin-top: 24px;
        display: flex;
        gap: 8px;
        align-items: center;
        color: #64748b;
        font-size: 12px;
    }
    
    .shield-footer-dot {
        width: 6px;
        height: 6px;
        background: #4ade80;
        border-radius: 50%;
        animation: pulse 2s infinite;
    }
</style>

<div id="click-blocker">
    <div id="click-blocker-msg">⚠️ EXAM HIDDEN<br><span style="font-size:16px; font-weight:normal;">Face Lost. Return to continue.</span></div>
</div>

<!-- Intelligent Warning Overlay -->
<div id="warning-overlay" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(15,23,42,0.97); backdrop-filter:blur(25px); z-index:99995; font-family:'Inter',sans-serif;">
    <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); text-align:center; max-width:600px; width:90%;">
        <div style="width:100px; height:100px; background:linear-gradient(135deg, #fbbf24, #f59e0b); border-radius:50%; margin:0 auto 24px; display:flex; align-items:center; justify-content:center; font-size:50px; box-shadow:0 20px 60px rgba(251,191,36,0.4); animation:pulse 2s infinite;">⚠️</div>
        
        <h2 style="color:white; font-size:28px; font-weight:700; margin-bottom:16px;">Position Adjustment Required</h2>
        
        <div id="warning-message" style="color:#cbd5e1; font-size:18px; margin-bottom:32px; line-height:1.6;"></div>
        
        <div id="warning-instructions" style="background:rgba(255,255,255,0.05); padding:24px; border-radius:12px; border:1px solid rgba(255,255,255,0.1); margin-bottom:24px; text-align:left;">
            <div style="color:#fbbf24; font-weight:600; font-size:14px; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:16px;">📋 How to Fix:</div>
            <ul id="instruction-list" style="color:#94a3b8; font-size:15px; line-height:2; list-style:none; padding:0;">
            </ul>
        </div>
        
        <div style="display:flex; align-items:center; justify-content:center; gap:12px; color:#64748b; font-size:14px;">
            <div style="width:8px; height:8px; background:#fbbf24; border-radius:50%; animation:pulse 2s infinite;"></div>
            <span id="warning-timer">You have 8 seconds to adjust your position</span>
        </div>
        
        <div id="warning-countdown" style="margin-top:20px; font-size:48px; font-weight:700; color:#fbbf24;">8</div>
    </div>
</div>

<div id="ai-shield">
    <div id="shield-icon">🛡️</div>
    <div id="shield-title">AI Proctor System</div>
    <div id="shield-status">Initializing secure monitoring...</div>
    
    <!-- Progress Bar -->
    <div style="width: 480px; background: rgba(255,255,255,0.1); height: 8px; border-radius: 10px; margin: 16px 0; overflow: hidden;">
        <div id="init-progress" style="width: 0%; height: 100%; background: linear-gradient(90deg, #667eea, #764ba2); transition: width 0.5s ease;"></div>
    </div>
    
    <!-- Step Indicators -->
    <div id="init-steps" style="width: 480px; text-align: left; font-size: 13px; color: #94a3b8; margin-bottom: 20px;">
        <div style="display: flex; align-items: center; padding: 6px 0;">
            <span id="step1-icon" style="margin-right: 8px;">⏳</span>
            <span id="step1-text">Checking system requirements...</span>
        </div>
        <div style="display: flex; align-items: center; padding: 6px 0;">
            <span id="step2-icon" style="margin-right: 8px;">⏳</span>
            <span id="step2-text">Checking camera support...</span>
        </div>
        <div style="display: flex; align-items: center; padding: 6px 0;">
            <span id="step3-icon" style="margin-right: 8px;">⏳</span>
            <span id="step3-text">Requesting camera access...</span>
        </div>
        <div style="display: flex; align-items: center; padding: 6px 0;">
            <span id="step4-icon" style="margin-right: 8px;">⏳</span>
            <span id="step4-text">Loading AI model...</span>
        </div>
        <div style="display: flex; align-items: center; padding: 6px 0;">
            <span id="step5-icon" style="margin-right: 8px;">⏳</span>
            <span id="step5-text">Loading AI model...</span>
        </div>
        <div style="display: flex; align-items: center; padding: 6px 0;">
            <span id="step6-icon" style="margin-right: 8px;">⏳</span>
            <span id="step6-text">Initializing face detection...</span>
        </div>
        <div style="display: flex; align-items: center; padding: 6px 0;">
            <span id="step7-icon" style="margin-right: 8px;">⏳</span>
            <span id="step7-text">Environment scan required...</span>
        </div>
    </div>
    
    <div class="big-camera">
        <video id="webcam" autoplay playsinline muted></video>
    </div>
    
    <div class="shield-footer">
        <div class="shield-footer-dot"></div>
        <span id="shield-footer-text">Secure Connection Established</span>
    </div>
</div>

<div id="ai-hud" style="display:none;">
    <div id="hud-header">🛡️ AI PROCTOR ACTIVE</div>
    
    <div id="hud-content">
        <div class="status-grid">
            <div class="status-card">
                <div class="status-label">Status</div>
                <div class="status-value" id="debug-mode">NORMAL</div>
            </div>
            <div class="status-card">
                <div class="status-label">Risk Level</div>
                <div class="status-value" id="debug-suspicion">0%</div>
            </div>
        </div>
        
        <div id="mini-video-container">
        </div>
        
        <div id="heat-bar-container">
            <div id="heat-bar"></div>
        </div>
        
        <div class="metrics-section">
            <div class="metric-row">
                <span class="metric-label">Eye Tracking</span>
                <span class="metric-value" id="val-eye">0.00</span>
            </div>
            <div class="metric-row">
                <span class="metric-label">Head Position</span>
                <span class="metric-value" id="val-pitch">0.00</span>
            </div>
        </div>
        
        <div style="font-size: 10px; opacity: 0.5; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">Activity Log</div>
        <ul id="violation-log"></ul>
        
        <div style="text-align:center; color:#64748b; font-size:9px; margin-top:12px; opacity: 0.7;">Optimized • 10 FPS • Encrypted</div>
        <div style="text-align:center; color:#64748b; font-size:8px; margin-top:8px; opacity: 0.5; border-top: 1px solid rgba(255,255,255,0.05); padding-top:8px;">Powered by Medwax Corporation Africa Ltd.</div>
    </div>
</div>


<?php endif; ?>

<?php 
        $html = ob_get_contents();
        ob_end_clean();
        $this->content->text = $html;
        return $this->content;
    }
}
?>
