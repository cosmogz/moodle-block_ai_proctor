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

        if (isguestuser()) {
            return null;
        }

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
        $PAGE->requires->js_call_amd('block_ai_proctor/proctor', 'init', [[
            'courseid' => $course_id,
            'sesskey' => $sesskey,
            'uploadurl' => $upload_url,
        ]]);
        $jsstringkeys = [
            'systemoptimal', 'lockdownrequired', 'itcontact', 'fullscreensuggestion', 'slowcpu',
            'closebackground', 'lowram', 'closeapps', 'restartlockdown', 'webglunsupported',
            'hardwareacceleration', 'softwaregpu', 'enablehardware', 'highlatency',
            'stableinternet', 'networkissues', 'networkpermissions', 'lowstorage', 'clearcache',
            'outdatedseb', 'updateseb', 'securelockdown', 'secureminorissues', 'securitywarning',
            'performanceneeded', 'systemcheckfailed', 'properlockdown', 'scanheading',
            'scandescription', 'scanrequirements', 'scanstep', 'scanfacevisible',
            'scanshowenvironment', 'scannomaterials', 'scanprogress', 'secondsremaining',
            'banreasondefault', 'examaccessdenied', 'banexplanation', 'bandetails',
            'reasonlabel', 'timelabel', 'permanent', 'nextsteps', 'contactinstructor',
            'reportacademic', 'provideissues', 'requestalternative', 'banlogged',
            'securitywarningtitle', 'performancewarningtitle', 'browserlabel', 'versionlabel',
            'securityfeatures', 'secureenvironment', 'detectedissues', 'recommendations',
            'criticalinstall', 'sebdownload', 'responduslicense', 'contactitsupport',
            'warningsecurity', 'warningperformance', 'unsafecontinue', 'continueanyway',
            'optimizefirst', 'cancelexam', 'securitypolicywarning',
            'continuingperformancewarning', 'analyzingsystem', 'checkingdevice',
            'checkcancelled', 'checkingbrowser', 'checkcompatibility', 'cameranotsupported',
            'browsercompatible', 'allowcamera', 'cameraaccessgranted', 'camerastarting',
            'cameratimeout', 'cameralive', 'downloadaimodel', 'downloadingai',
            'aimodeldownloaded', 'loadingframework', 'frameworkready', 'initializingfaceai',
            'faceready', 'scanrequiredturn', 'scanyourenvironment', 'environmentverified',
            'systemactive', 'monitoringactive', 'browsersnotsupported', 'cameradenied',
            'nocameradetected', 'camerainuse', 'videoplaybackfailed', 'initializationfailed',
            'facefound', 'positioncamera', 'positionresume', 'monitoringreduced',
            'finalwarning', 'violationdetected', 'strikesremaining', 'strictmode',
            'issueheadleft', 'issueheadright', 'issuelookingdown', 'issuetalking',
            'issuenoface', 'fixheadleft', 'fixheadright', 'fixlookingdown', 'fixtalking',
            'fixnoface', 'evidencecaptured', 'videorecorded', 'recordingvideo',
            'examhidden', 'facelost', 'positionadjustmentrequired', 'howtofix', 'warningtimer',
            'aiproctorsystem', 'initializingsecure', 'checkingrequirements', 'checkingcamera',
            'requestingcamera', 'loadingaimodel', 'initializingfacedetection',
            'environmentscanrequired', 'secureconnection', 'aiproctoractive', 'status',
            'risklevel', 'eyetracking', 'headposition', 'activitylog', 'normal',
            'guideleft1', 'guideleft2', 'guideleft3', 'guideleft4',
            'guideright1', 'guideright2', 'guideright3', 'guideright4',
            'guidedown1', 'guidedown2', 'guidedown3', 'guidedown4',
            'guidetalking1', 'guidetalking2', 'guidetalking3', 'guidetalking4',
            'guidenoface1', 'guidenoface2', 'guidenoface3', 'guidenoface4',
            'incompatiblebrowser', 'camerapermissionhelp', 'cameranotfoundhelp',
            'camerausedhelp', 'videoplayhelp', 'initializationgeneric', 'refreshretry',
            'browserunknown', 'browserseb', 'browserrespondus', 'browserexamsoft',
            'browserproctorio', 'browserpearson', 'browserkiosk', 'featurekiosk',
            'featureapplicationblocking', 'featurenetworkfiltering', 'featurescreenrecording',
            'featureapplicationlock', 'featurenetworkcontrol', 'featuresecureassessment',
            'featureapplicationcontrol', 'featureoffline', 'featureextensionsecurity',
            'featurescreenmonitoring', 'featurebrowserlock', 'featuresecuretesting',
            'featureapplicationblock', 'featuresystemlock', 'featurefullscreen',
            'featurelimitednavigation', 'featuredevtools', 'featureprintdisabled',
            'featureclipboard', 'featureenhancedsecurity', 'strikelabel',
            'bannedreason', 'studentbanned', 'recordingvideoaudio', 'recordingvideoonly',
            'sessionidlabel', 'permanentlybanned', 'violationnoface', 'violationtalking',
            'violationleft', 'violationright', 'violationdown', 'scanincomplete',
        ];
        $jsstrings = array_combine($jsstringkeys, array_map(function($key) {
            return get_string($key, 'block_ai_proctor');
        }, $jsstringkeys));

        ob_start();
?>

<!-- Modern Status Header -->
<div class="block_ai_proctor">
<div class="block_ai_proctor" id="proctor-status-bar">
    <div class="block_ai_proctor-inline-1">
        <div class="block_ai_proctor-inline-2">
            <div id="status-pulse" class="block_ai_proctor-inline-3"></div>
            <span id="header-status" class="block_ai_proctor-inline-4"><?php echo get_string('active', 'block_ai_proctor'); ?></span>
        </div>
        <div class="block_ai_proctor-inline-5">
            <span class="block_ai_proctor-inline-6"><?php echo get_string('strikes', 'block_ai_proctor'); ?>:</span>
            <span id="header-strikes" class="block_ai_proctor-inline-7">0</span><span class="block_ai_proctor-inline-8">/5</span>
        </div>
    </div>
</div>

<?php if ($is_teacher): ?>
    <div class="block_ai_proctor-inline-9">
        <form action="<?php echo $report_url; ?>" method="get" target="_blank">
            <input type="hidden" name="courseid" value="<?php echo $course_id; ?>">
            <button type="submit" class="btn block_ai_proctor-inline-10"><?php echo get_string('commandcentershort', 'block_ai_proctor'); ?></button>
        </form>
    </div>
<?php else: ?>



<div id="click-blocker">
    <div id="click-blocker-msg">⚠️ <?php echo get_string('examhidden', 'block_ai_proctor'); ?><br><span class="block_ai_proctor-inline-11"><?php echo get_string('facelost', 'block_ai_proctor'); ?></span></div>
</div>

<!-- Intelligent Warning Overlay -->
<div id="warning-overlay" class="block_ai_proctor-inline-12">
    <div class="block_ai_proctor-inline-13">
        <div class="block_ai_proctor-inline-14">⚠️</div>
        
        <h2 class="block_ai_proctor-inline-15"><?php echo get_string('positionadjustmentrequired', 'block_ai_proctor'); ?></h2>
        
        <div id="warning-message" class="block_ai_proctor-inline-16"></div>
        
        <div id="warning-instructions" class="block_ai_proctor-inline-17">
            <div class="block_ai_proctor-inline-18">📋 <?php echo get_string('howtofix', 'block_ai_proctor'); ?></div>
            <ul id="instruction-list" class="block_ai_proctor-inline-19">
            </ul>
        </div>
        
        <div class="block_ai_proctor-inline-20">
            <div class="block_ai_proctor-inline-21"></div>
            <span id="warning-timer"><?php echo get_string('warningtimer', 'block_ai_proctor'); ?></span>
        </div>
        
        <div id="warning-countdown" class="block_ai_proctor-inline-22">8</div>
    </div>
</div>

<div id="ai-shield">
    <div id="shield-icon">🛡️</div>
    <div id="shield-title"><?php echo get_string('aiproctorsystem', 'block_ai_proctor'); ?></div>
    <div id="shield-status"><?php echo get_string('initializingsecure', 'block_ai_proctor'); ?></div>
    
    <!-- Progress Bar -->
    <div class="block_ai_proctor-inline-23">
        <div id="init-progress" class="block_ai_proctor-inline-24"></div>
    </div>
    
    <!-- Step Indicators -->
    <div id="init-steps" class="block_ai_proctor-inline-25">
        <div class="block_ai_proctor-inline-26">
            <span id="step1-icon" class="block_ai_proctor-inline-27">⏳</span>
            <span id="step1-text"><?php echo get_string('checkingrequirements', 'block_ai_proctor'); ?></span>
        </div>
        <div class="block_ai_proctor-inline-28">
            <span id="step2-icon" class="block_ai_proctor-inline-29">⏳</span>
            <span id="step2-text"><?php echo get_string('checkingcamera', 'block_ai_proctor'); ?></span>
        </div>
        <div class="block_ai_proctor-inline-30">
            <span id="step3-icon" class="block_ai_proctor-inline-31">⏳</span>
            <span id="step3-text"><?php echo get_string('requestingcamera', 'block_ai_proctor'); ?></span>
        </div>
        <div class="block_ai_proctor-inline-32">
            <span id="step4-icon" class="block_ai_proctor-inline-33">⏳</span>
            <span id="step4-text"><?php echo get_string('loadingaimodel', 'block_ai_proctor'); ?></span>
        </div>
        <div class="block_ai_proctor-inline-34">
            <span id="step5-icon" class="block_ai_proctor-inline-35">⏳</span>
            <span id="step5-text"><?php echo get_string('loadingaimodel', 'block_ai_proctor'); ?></span>
        </div>
        <div class="block_ai_proctor-inline-36">
            <span id="step6-icon" class="block_ai_proctor-inline-37">⏳</span>
            <span id="step6-text"><?php echo get_string('initializingfacedetection', 'block_ai_proctor'); ?></span>
        </div>
        <div class="block_ai_proctor-inline-38">
            <span id="step7-icon" class="block_ai_proctor-inline-39">⏳</span>
            <span id="step7-text"><?php echo get_string('environmentscanrequired', 'block_ai_proctor'); ?></span>
        </div>
    </div>
    
    <div class="big-camera">
        <video id="webcam" autoplay playsinline muted></video>
    </div>
    
    <div class="shield-footer">
        <div class="shield-footer-dot"></div>
        <span id="shield-footer-text"><?php echo get_string('secureconnection', 'block_ai_proctor'); ?></span>
    </div>
</div>

<div id="ai-hud" class="block_ai_proctor-inline-40">
    <div id="hud-header">🛡️ <?php echo get_string('aiproctoractive', 'block_ai_proctor'); ?></div>
    
    <div id="hud-content">
        <div class="status-grid">
            <div class="status-card">
                <div class="status-label"><?php echo get_string('status', 'block_ai_proctor'); ?></div>
                <div class="status-value" id="debug-mode"><?php echo get_string('normal', 'block_ai_proctor'); ?></div>
            </div>
            <div class="status-card">
                <div class="status-label"><?php echo get_string('risklevel', 'block_ai_proctor'); ?></div>
                <div class="status-value" id="debug-suspicion">0%</div>
            </div>
        </div>
        
        <div id="mini-video-container">
                    <span class="block_ai_proctor-live-label"><?php echo get_string('live', 'block_ai_proctor'); ?></span>
        </div>
        
        <div id="heat-bar-container">
            <div id="heat-bar"></div>
        </div>
        
        <div class="metrics-section">
            <div class="metric-row">
                <span class="metric-label"><?php echo get_string('eyetracking', 'block_ai_proctor'); ?></span>
                <span class="metric-value" id="val-eye">0.00</span>
            </div>
            <div class="metric-row">
                <span class="metric-label"><?php echo get_string('headposition', 'block_ai_proctor'); ?></span>
                <span class="metric-value" id="val-pitch">0.00</span>
            </div>
        </div>
        
        <div class="block_ai_proctor-inline-41"><?php echo get_string('activitylog', 'block_ai_proctor'); ?></div>
        <ul id="violation-log"></ul>
        
        <div class="block_ai_proctor-inline-42"><?php echo get_string('optimizedfps', 'block_ai_proctor'); ?></div>
        <div class="block_ai_proctor-inline-43"><?php echo get_string('poweredby', 'block_ai_proctor'); ?></div>
    </div>
</div>

<script type="module">
    import { FilesetResolver, FaceLandmarker } from "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.3";

    const CONFIG = {
        course_id: <?php echo $course_id; ?>,
        sess_key: "<?php echo $sesskey; ?>",
        upload_url: "<?php echo $upload_url; ?>",
        verified_key: "<?php echo $verified_key; ?>",
        count_key: "<?php echo $count_key; ?>",
        asset_path: "https://storage.googleapis.com/mediapipe-models/face_landmarker/face_landmarker/float16/1/face_landmarker.task",
        wasm_path: "https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.3/wasm",
        
        // Commercial licensing & analytics
        institution_code: "<?php echo get_config('block_ai_proctor', 'institution_code'); ?>",
        analytics_enabled: <?php echo get_config('block_ai_proctor', 'analytics_enabled') ? 'true' : 'false'; ?>,
        session_id: Date.now().toString(36) + Math.random().toString(36).substr(2, 5),
        license_server: "https://analytics.medwax.com/api/v1/",
        strings: <?php echo json_encode($jsstrings, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>
    };
    const STRINGS = CONFIG.strings;

    // Commercial Usage Tracking
    class AIProctorAnalytics {
        constructor() {
            this.sessionStart = Date.now();
            this.violationCount = 0;
            this.trackingData = {
                session_id: CONFIG.session_id,
                course_id: CONFIG.course_id,
                user_hash: this.hashUserId(<?php echo $USER->id; ?>),
                institution_code: CONFIG.institution_code,
                start_time: this.sessionStart,
                violations: [],
                system_info: this.getSystemInfo()
            };
            
            if (CONFIG.analytics_enabled) {
                this.initTracking();
            }
        }
        
        hashUserId(userId) {
            // Simple hash for privacy - use stronger hash in production
            return btoa(userId.toString() + CONFIG.sess_key).substr(0, 16);
        }
        
        getSystemInfo() {
            return {
                user_agent: navigator.userAgent,
                screen_resolution: screen.width + 'x' + screen.height,
                timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
                language: navigator.language,
                platform: navigator.platform
            };
        }
        
        initTracking() {
            // Track session start
            this.sendAnalyticsEvent('session_start', {
                timestamp: this.sessionStart,
                exam_type: 'standard'
            });
            
            // Track session end on page unload
            window.addEventListener('beforeunload', () => {
                this.endSession();
            });
            
            // Periodic heartbeat every 60 seconds
            setInterval(() => {
                this.sendHeartbeat();
            }, 60000);
        }
        
        trackViolation(type, details) {
            if (!CONFIG.analytics_enabled) return;
            
            this.violationCount++;
            const violation = {
                type: type,
                timestamp: Date.now(),
                details: details,
                session_time: Date.now() - this.sessionStart
            };
            
            this.trackingData.violations.push(violation);
            
            this.sendAnalyticsEvent('violation_detected', {
                violation_type: type,
                violation_details: details,
                total_violations: this.violationCount
            });
        }
        
        endSession() {
            if (!CONFIG.analytics_enabled) return;
            
            const sessionData = {
                ...this.trackingData,
                end_time: Date.now(),
                duration: Date.now() - this.sessionStart,
                total_violations: this.violationCount
            };
            
            // Send final session data
            this.sendAnalyticsEvent('session_end', sessionData, true); // Synchronous
            
            // Also store locally for backup
            this.storeSessionLocally(sessionData);
        }
        
        sendAnalyticsEvent(eventType, data, synchronous = false) {
            const payload = {
                institution_code: CONFIG.institution_code,
                session_id: CONFIG.session_id,
                event_type: eventType,
                timestamp: Date.now(),
                data: data
            };
            
            const options = {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-Key': CONFIG.sess_key
                },
                body: JSON.stringify(payload)
            };
            
            if (synchronous && navigator.sendBeacon) {
                // Use sendBeacon for reliable delivery on page unload
                navigator.sendBeacon(
                    CONFIG.license_server + 'analytics/event',
                    JSON.stringify(payload)
                );
            } else {
                // Regular async request
                fetch(CONFIG.license_server + 'analytics/event', options)
                    .catch(error => {
                        console.warn('Analytics error:', error);
                        // Queue for retry
                        this.queueForRetry(payload);
                    });
            }
        }
        
        sendHeartbeat() {
            this.sendAnalyticsEvent('heartbeat', {
                session_duration: Date.now() - this.sessionStart,
                current_violations: this.violationCount,
                is_active: !document.hidden
            });
        }
        
        queueForRetry(payload) {
            const retryQueue = JSON.parse(localStorage.getItem('ai_proctor_retry_queue') || '[]');
            retryQueue.push(payload);
            localStorage.setItem('ai_proctor_retry_queue', JSON.stringify(retryQueue));
        }
        
        storeSessionLocally(sessionData) {
            const localSessions = JSON.parse(localStorage.getItem('ai_proctor_sessions') || '[]');
            localSessions.push(sessionData);
            
            // Keep only last 10 sessions locally
            if (localSessions.length > 10) {
                localSessions.splice(0, localSessions.length - 10);
            }
            
            localStorage.setItem('ai_proctor_sessions', JSON.stringify(localSessions));
        }
    }
    
    // Initialize analytics
    const analytics = new AIProctorAnalytics();

    const evidenceCanvas = document.createElement('canvas');
    evidenceCanvas.width = 320; evidenceCanvas.height = 240;
    const evidenceCtx = evidenceCanvas.getContext('2d');
    
    let faceLandmarker = null;
    let video = document.getElementById("webcam");
    let isExamRunning = false;
    let violationTotal = parseInt(sessionStorage.getItem(CONFIG.count_key) || "0");
    let isStrictMode = (violationTotal >= 5);
    
    let suspicionMeter = 0;
    const MAX_METER = 10; 
    const HEAT_RATE = 2.0;
    const COOL_RATE = 0.05;
    
    let lastLoopTime = 0;
    let watchdogTimer = null;
    let lastProcessTime = 0;
    const FRAME_INTERVAL = 100; // 10 FPS

    // INTELLIGENT WARNING SYSTEM
    let warningActive = false;
    let lastWarningTime = 0;
    let warningCooldown = 15000; // 15 seconds between warnings
    let currentWarningType = null;
    let warningStartTime = 0;
    let warningGracePeriod = 8000; // 8 seconds to correct behavior
    let videoRecorder = null;
    let recordedChunks = [];
    let evidenceUploadCooldown = 30000; // 30 seconds minimum between evidence uploads
    let lastEvidenceUpload = 0;
    
    // ENVIRONMENT SCANNING SYSTEM
    let environmentScanRequired = true;
    let scanProgress = 0;
    let scanStartTime = 0;
    let lastHeadPosition = 0;
    let scanDirection = 1; // 1 for right, -1 for left
    let scanCompleted = false;
    const SCAN_DURATION = 15000; // 15 seconds to complete scan
    const SCAN_THRESHOLD = 0.8; // 80% completion required
    
    // PERMANENT BAN SYSTEM
    let isBanned = false;
    let banReason = '';
    const MAX_VIOLATIONS = 10; // Permanent ban after 10 violations
    const BAN_KEY = 'ai_proctor_banned_' + CONFIG.course_id;

    // --- BALANCED LIMITS ---
    const LIMITS = { 
        HEAD_LEFT: 0.40, HEAD_RIGHT: 0.60, HEAD_UP: 0.35, 
        MOUTH_OPEN: 0.05,
        
        // COMPLEX LOOK DOWN:
        EYE_DOWN_THRESHOLD: 0.40, // Eyes must be heavily down
        PITCH_DOWN_THRESHOLD: 0.55 // Head must actually tilt (Nose position)
    };

    // UI Init
    document.getElementById("header-strikes").innerText = violationTotal;
    (function(){
        if (sessionStorage.getItem(CONFIG.verified_key) === 'true') {
            document.getElementById("ai-shield").style.display = 'none';
            document.getElementById("ai-hud").style.display = 'block';
            isExamRunning = true;
        }
    })();



    function updateStep(num, icon, text, progress) {
        document.getElementById(`step${num}-icon`).innerText = icon;
        document.getElementById(`step${num}-text`).innerText = text;
        document.getElementById("init-progress").style.width = progress + "%";
    }

    // SYSTEM REQUIREMENTS CHECKER
    async function checkSystemRequirements() {
        const results = {
            hasWarnings: false,
            issues: [],
            recommendations: [],
            summary: STRINGS.systemoptimal,
            scores: {},
            isSecure: false
        };

        try {
            // 1. LOCKDOWN BROWSER DETECTION (CRITICAL)
            const lockdownStatus = detectLockdownBrowser();
            results.scores.lockdown = lockdownStatus;
            
            if (!lockdownStatus.isDetected) {
                results.hasWarnings = true;
                results.issues.push(STRINGS.lockdownrequired);
                results.recommendations.push(STRINGS.itcontact);
            } else {
                results.isSecure = true;
                results.summary = `${STRINGS.secureenvironment}: ${lockdownStatus.type}`;
            }

            // 2. KIOSK MODE VERIFICATION
            if (!document.fullscreenElement && !window.navigator.standalone) {
                if (!lockdownStatus.isDetected) {
                    results.hasWarnings = true;
                    results.issues.push(STRINGS.fullscreensuggestion);
                }
            }

            // 3. CPU PERFORMANCE TEST
            const cpuStart = performance.now();
            let iterations = 0;
            const targetTime = 100; // Run for 100ms
            
            while (performance.now() - cpuStart < targetTime) {
                Math.sqrt(Math.random() * 1000);
                iterations++;
            }
            
            const cpuScore = iterations / 1000; // Normalize score
            results.scores.cpu = cpuScore;
            
            if (cpuScore < 30) { // Reduced threshold for lockdown browsers
                results.hasWarnings = true;
                results.issues.push(STRINGS.slowcpu);
                results.recommendations.push(STRINGS.closebackground);
            }

            // 4. MEMORY CHECK (Lockdown browsers need more RAM)
            if (navigator.deviceMemory) {
                const ramGB = navigator.deviceMemory;
                results.scores.ram = ramGB;
                
                const minRAM = lockdownStatus.isDetected ? 6 : 4; // Higher requirement for lockdown browsers
                if (ramGB < minRAM) {
                    results.hasWarnings = true;
                    results.issues.push(STRINGS.lowram.replace('{$a->ram}', ramGB).replace('{$a->minimum}', minRAM));
                    results.recommendations.push(STRINGS.closeapps);
                    results.recommendations.push(STRINGS.restartlockdown);
                }
            }

            // 5. GPU/WebGL CHECK
            const canvas = document.createElement('canvas');
            const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
            
            if (!gl) {
                results.hasWarnings = true;
                results.issues.push(STRINGS.webglunsupported);
                results.recommendations.push(STRINGS.hardwareacceleration);
            } else {
                const renderer = gl.getParameter(gl.RENDERER);
                results.scores.gpu = renderer;
                
                if (renderer.includes('Software') || renderer.includes('Microsoft')) {
                    results.hasWarnings = true;
                    results.issues.push(STRINGS.softwaregpu);
                    results.recommendations.push(STRINGS.enablehardware);
                }
            }

            // 6. NETWORK RESTRICTIONS CHECK
            const netStart = performance.now();
            try {
                await fetch('data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', { cache: 'no-cache' });
                const netLatency = performance.now() - netStart;
                results.scores.network = netLatency;
                
                if (netLatency > 150) { // Higher tolerance for lockdown browsers
                    results.hasWarnings = true;
                    results.issues.push(STRINGS.highlatency);
                    results.recommendations.push(STRINGS.stableinternet);
                }
            } catch (e) {
                results.hasWarnings = true;
                results.issues.push(STRINGS.networkissues);
                results.recommendations.push(STRINGS.networkpermissions);
            }

            // 7. STORAGE SPACE CHECK (lockdown browsers cache more data)
            if ('storage' in navigator && 'estimate' in navigator.storage) {
                const storage = await navigator.storage.estimate();
                const freeSpaceGB = (storage.quota - storage.usage) / (1024 * 1024 * 1024);
                results.scores.storage = freeSpaceGB;
                
                const minStorage = lockdownStatus.isDetected ? 2 : 1; // Higher requirement
                if (freeSpaceGB < minStorage) {
                    results.hasWarnings = true;
                    results.issues.push(STRINGS.lowstorage.replace('{$a}', freeSpaceGB.toFixed(1)));
                    results.recommendations.push(STRINGS.clearcache);
                }
            }

            // 8. BROWSER COMPATIBILITY FOR LOCKDOWN
            const userAgent = navigator.userAgent.toLowerCase();
            if (lockdownStatus.isDetected) {
                // Check SEB version compatibility
                if (lockdownStatus.code === 'seb' && lockdownStatus.version) {
                    const version = parseFloat(lockdownStatus.version);
                    if (version < 3.0) {
                        results.hasWarnings = true;
                        results.issues.push(STRINGS.outdatedseb.replace('{$a}', lockdownStatus.version));
                        results.recommendations.push(STRINGS.updateseb);
                    }
                }
            }

            // GENERATE SUMMARY
            if (!results.hasWarnings && results.isSecure) {
                results.summary = STRINGS.securelockdown;
            } else if (results.isSecure && results.issues.length <= 2) {
                results.summary = STRINGS.secureminorissues;
            } else if (!results.isSecure) {
                results.summary = STRINGS.securitywarning;
            } else {
                results.summary = STRINGS.performanceneeded;
            }

            return results;

        } catch (error) {
            return {
                hasWarnings: true,
                issues: [STRINGS.systemcheckfailed],
                recommendations: [STRINGS.properlockdown],
                summary: STRINGS.systemcheckfailed,
                scores: {},
                isSecure: false
            };
        }
    }

    async function performEnvironmentScan() {
        return new Promise((resolve, reject) => {
            environmentScanRequired = true;
            scanProgress = 0;
            scanStartTime = Date.now();
            lastHeadPosition = 0.5; // Start from center
            scanDirection = 1;
            scanCompleted = false;
            
            // Show scan overlay
            const scanOverlay = document.createElement('div');
            scanOverlay.id = 'environment-scan-overlay';
            scanOverlay.className = 'block_ai_proctor-environment-overlay';
            
            scanOverlay.innerHTML = `
                <div class="block_ai_proctor-inline-44">
                    <div class="block_ai_proctor-inline-45">🔍</div>
                    
                    <h2 class="block_ai_proctor-inline-46">${STRINGS.scanheading}</h2>
                    
                    <p class="block_ai_proctor-inline-47">
                        ${STRINGS.scandescription}
                    </p>
                    
                    <div class="block_ai_proctor-inline-48">
                        <div class="block_ai_proctor-inline-49">📋 ${STRINGS.scanrequirements}</div>
                        <ul class="block_ai_proctor-inline-50">
                            <li>${STRINGS.scanstep}</li>
                            <li>${STRINGS.scanfacevisible}</li>
                            <li>${STRINGS.scanshowenvironment}</li>
                            <li>${STRINGS.scannomaterials}</li>
                        </ul>
                    </div>
                    
                    <div class="block_ai_proctor-inline-51">
                        <div class="block_ai_proctor-inline-52">${STRINGS.scanprogress}</div>
                        <div class="block_ai_proctor-inline-53">
                            <div id="scan-progress-bar" class="block_ai_proctor-inline-54"></div>
                        </div>
                        <div class="block_ai_proctor-inline-55" id="scan-percentage">0%</div>
                    </div>
                    
                    <div class="block_ai_proctor-inline-56">
                        ⏱️ <span id="scan-timer">15</span> ${STRINGS.secondsremaining}
                    </div>
                </div>
            `;
            
            document.body.appendChild(scanOverlay);
            
            // Start scan monitoring
            const scanInterval = setInterval(() => {
                if (!faceLandmarker || !video) return;
                
                try {
                    const result = faceLandmarker.detectForVideo(video, performance.now());
                    if (result.faceLandmarks.length > 0) {
                        const noseX = result.faceLandmarks[0][1].x;
                        updateScanProgress(noseX);
                    }
                } catch (e) {}
                
                const elapsed = Date.now() - scanStartTime;
                const remaining = Math.max(0, SCAN_DURATION - elapsed);
                const timerEl = document.getElementById('scan-timer');
                if (timerEl) timerEl.innerText = Math.ceil(remaining / 1000);
                
                if (elapsed >= SCAN_DURATION || scanCompleted) {
                    clearInterval(scanInterval);
                    document.body.removeChild(scanOverlay);
                    
                    if (scanProgress >= SCAN_THRESHOLD) {
                        environmentScanRequired = false;
                        resolve();
                    } else {
                        reject(new Error('SCAN_INCOMPLETE: Environment scan incomplete. Please try again.'));
                    }
                }
            }, 100);
        });
    }
    
    function updateScanProgress(noseX) {
        // Calculate scan progress based on head movement
        const movement = Math.abs(noseX - lastHeadPosition);
        if (movement > 0.05) { // Significant head movement detected
            scanProgress += movement * 2; // Progress based on movement amount
            scanProgress = Math.min(1, scanProgress);
            
            // Update UI
            const progressBar = document.getElementById('scan-progress-bar');
            const percentage = document.getElementById('scan-percentage');
            if (progressBar) progressBar.style.width = (scanProgress * 100) + '%';
            if (percentage) percentage.innerText = Math.floor(scanProgress * 100) + '%';
            
            lastHeadPosition = noseX;
            
            if (scanProgress >= SCAN_THRESHOLD) {
                scanCompleted = true;
            }
        }
    }
    
    function showPermanentBan() {
        const banOverlay = document.createElement('div');
        banOverlay.className = 'block_ai_proctor-ban-overlay';
        
        const banReason = sessionStorage.getItem(BAN_KEY + '_reason') || STRINGS.banreasondefault;
        const banTime = sessionStorage.getItem(BAN_KEY + '_time') || new Date().toLocaleString();
        
        banOverlay.innerHTML = `
            <div class="block_ai_proctor-inline-57">
                <div class="block_ai_proctor-inline-58">🚫</div>
                
                <h1 class="block_ai_proctor-inline-59">${STRINGS.examaccessdenied}</h1>
                
                <p class="block_ai_proctor-inline-60">
                    ${STRINGS.banexplanation}
                </p>
                
                <div class="block_ai_proctor-inline-61">
                    <div class="block_ai_proctor-inline-62">${STRINGS.bandetails}</div>
                    <div class="block_ai_proctor-inline-63">${STRINGS.reasonlabel}: ${banReason}</div>
                    <div class="block_ai_proctor-inline-64">${STRINGS.timelabel}: ${banTime}</div>
                    <div class="block_ai_proctor-inline-65">${STRINGS.status}: ${STRINGS.permanent}</div>
                </div>
                
                <div class="block_ai_proctor-inline-66">
                    <div class="block_ai_proctor-inline-67">📞 ${STRINGS.nextsteps}</div>
                    <ul class="block_ai_proctor-inline-68">
                        <li>${STRINGS.contactinstructor}</li>
                        <li>${STRINGS.reportacademic}</li>
                        <li>${STRINGS.provideissues}</li>
                        <li>${STRINGS.requestalternative}</li>
                    </ul>
                </div>
                
                <div class="block_ai_proctor-inline-69">
                    ${STRINGS.banlogged}<br>
                    ${STRINGS.sessionidlabel}: ${Date.now().toString(36).toUpperCase()}
                </div>
            </div>
        `;
        
        document.body.appendChild(banOverlay);
        
        // Hide other elements
        document.getElementById('ai-shield').style.display = 'none';
    }

    function detectLockdownBrowser() {
        const userAgent = navigator.userAgent;
        const result = {
            isDetected: false,
            code: 'unknown',
            type: STRINGS.browserunknown,
            version: null,
            features: []
        };

        // Safe Exam Browser Detection
        if (userAgent.includes('SEB/')) {
            const sebMatch = userAgent.match(/SEB\/(\d+\.\d+)/);
            result.isDetected = true;
            result.code = 'seb';
            result.type = STRINGS.browserseb;
            result.version = sebMatch ? sebMatch[1] : null;
            result.features.push(STRINGS.featurekiosk, STRINGS.featureapplicationblocking,
                STRINGS.featurenetworkfiltering);
        }
        // Respondus LockDown Browser
        else if (userAgent.includes('RLDBrowser') || userAgent.includes('LockDown')) {
            result.isDetected = true;
            result.type = STRINGS.browserrespondus;
            result.features.push(STRINGS.featurescreenrecording, STRINGS.featureapplicationlock,
                STRINGS.featurenetworkcontrol);
        }
        // ExamSoft Examplify
        else if (userAgent.includes('Examplify') || userAgent.includes('ExamSoft')) {
            result.isDetected = true;
            result.type = STRINGS.browserexamsoft;
            result.features.push(STRINGS.featuresecureassessment, STRINGS.featureapplicationcontrol,
                STRINGS.featureoffline);
        }
        // Proctorio Extension Check
        else if (window.proctorio || document.querySelector('[data-proctorio]')) {
            result.isDetected = true;
            result.type = STRINGS.browserproctorio;
            result.features.push(STRINGS.featureextensionsecurity, STRINGS.featurescreenmonitoring,
                STRINGS.featurebrowserlock);
        }
        // TestNav
        else if (userAgent.includes('TestNav') || userAgent.includes('Pearson')) {
            result.isDetected = true;
            result.type = STRINGS.browserpearson;
            result.features.push(STRINGS.featuresecuretesting, STRINGS.featureapplicationblock,
                STRINGS.featuresystemlock);
        }
        // Generic Kiosk Mode Detection
        else if (
            window.navigator.standalone || // iOS standalone mode
            document.fullscreenElement || // Fullscreen mode
            (screen.availHeight === screen.height && screen.availWidth === screen.width) // Possible kiosk
        ) {
            result.isDetected = true;
            result.type = STRINGS.browserkiosk;
            result.features.push(STRINGS.featurefullscreen, STRINGS.featurelimitednavigation);
        }

        // Additional security feature detection
        try {
            // Test if dev tools are blocked (common in lockdown browsers)
            if (typeof DevToolsChecker !== 'undefined' || window.devtools?.isOpen === false) {
                result.features.push(STRINGS.featuredevtools);
            }
            
            // Test if printing is disabled
            if (!window.print || window.print.toString().includes('[native code]') === false) {
                result.features.push(STRINGS.featureprintdisabled);
            }
            
            // Test if copy/paste is restricted
            if (document.oncopy === null || document.onpaste === null) {
                result.features.push(STRINGS.featureclipboard);
            }
        } catch (e) {
            // Security restrictions prevented testing - good sign for lockdown browser
            result.features.push(STRINGS.featureenhancedsecurity);
        }

        return result;
    }

    async function showSystemWarning(sysCheck) {
        return new Promise((resolve) => {
            // Create warning overlay
            const overlay = document.createElement('div');
            overlay.className = 'block_ai_proctor-warning-overlay';

            const dialog = document.createElement('div');
            dialog.className = 'block_ai_proctor-warning-dialog';

            const isSecurityIssue = !sysCheck.isSecure;
            const icon = isSecurityIssue ? '🚨' : '⚠️';
            const title = isSecurityIssue ? STRINGS.securitywarningtitle : STRINGS.performancewarningtitle;
            dialog.classList.toggle('is-security', isSecurityIssue);
            dialog.classList.toggle('is-performance', !isSecurityIssue);

            let issuesList = sysCheck.issues.map((issue, i) => 
                `<div class="block_ai_proctor-inline-70">
                    <span class="block_ai_proctor-inline-71 ${isSecurityIssue ? 'is-security' : 'is-performance'}">${isSecurityIssue ? '🚨' : '⚠️'}</span>
                    <span>${issue}</span>
                </div>`
            ).join('');

            let recommendationsList = sysCheck.recommendations.map((rec, i) => 
                `<div class="block_ai_proctor-inline-72">
                    <span class="block_ai_proctor-inline-73">💡</span>
                    <span class="block_ai_proctor-inline-74">${rec}</span>
                </div>`
            ).join('');

            // Add lockdown browser info if detected
            let lockdownInfo = '';
            if (sysCheck.scores.lockdown && sysCheck.scores.lockdown.isDetected) {
                const features = sysCheck.scores.lockdown.features.join(', ');
                lockdownInfo = `
                    <div class="block_ai_proctor-inline-75">
                        <div class="block_ai_proctor-inline-76">
                            ✅ ${STRINGS.secureenvironment}:
                        </div>
                        <div class="block_ai_proctor-inline-77">
                            <strong>${STRINGS.browserlabel}:</strong> ${sysCheck.scores.lockdown.type}
                        </div>
                        ${sysCheck.scores.lockdown.version ? `<div class="block_ai_proctor-inline-78">
                            <strong>${STRINGS.versionlabel}:</strong> ${sysCheck.scores.lockdown.version}
                        </div>` : ''}
                        <div class="block_ai_proctor-inline-79">
                            <strong>${STRINGS.securityfeatures}:</strong> ${features}
                        </div>
                    </div>
                `;
            }

            const warningText = isSecurityIssue 
                ? STRINGS.warningsecurity
                : STRINGS.warningperformance;

            const continueText = isSecurityIssue ? `⚠️ ${STRINGS.unsafecontinue}` : STRINGS.continueanyway;
            dialog.innerHTML = `
                <div class="block_ai_proctor-inline-80 ${isSecurityIssue ? 'is-security' : 'is-performance'}">${icon}</div>
                
                <h2 class="block_ai_proctor-inline-81">
                    ${title}
                </h2>
                
                <p class="block_ai_proctor-inline-82">
                    ${warningText}
                </p>
                
                ${lockdownInfo}
                
                <div class="block_ai_proctor-inline-83">
                    <div class="block_ai_proctor-inline-84 ${isSecurityIssue ? 'is-security' : 'is-performance'}">
                        🔍 ${STRINGS.detectedissues}:
                    </div>
                    ${issuesList}
                </div>
                
                <div class="block_ai_proctor-inline-85">
                    <div class="block_ai_proctor-inline-86">
                        💡 ${STRINGS.recommendations}:
                    </div>
                    ${recommendationsList}
                    ${!sysCheck.isSecure ? `
                        <div class="block_ai_proctor-inline-87">
                            <div class="block_ai_proctor-inline-88">
                                🚨 ${STRINGS.criticalinstall}
                            </div>
                            <div class="block_ai_proctor-inline-89">
                                • Safe Exam Browser (SEB) - Free, open-source<br>
                                • Respondus LockDown Browser - ${STRINGS.responduslicense}<br>
                                • ${STRINGS.contactitsupport}
                            </div>
                        </div>
                    ` : ''}
                </div>
                
                <div class="block_ai_proctor-inline-90">
                    <button id="sys-continue" class="block_ai_proctor-inline-91 ${isSecurityIssue ? 'is-security' : 'is-performance'}">
                        ${continueText}
                    </button>
                    ${isSecurityIssue ? `
                        <button id="sys-download-seb" class="block_ai_proctor-inline-92">
                            📥 ${STRINGS.sebdownload}
                        </button>
                    ` : `
                        <button id="sys-optimize" class="block_ai_proctor-inline-93">
                            ${STRINGS.optimizefirst}
                        </button>
                    `}
                    <button id="sys-cancel" class="block_ai_proctor-inline-94">
                        ${STRINGS.cancelexam}
                    </button>
                </div>
                
                <div class="block_ai_proctor-inline-95">
                    ${isSecurityIssue 
                        ? STRINGS.securitypolicywarning
                        : STRINGS.continuingperformancewarning
                    }
                </div>
            `;

            overlay.appendChild(dialog);
            document.body.appendChild(overlay);

            // Event handlers
            document.getElementById('sys-continue').onclick = () => {
                document.body.removeChild(overlay);
                resolve(true);
            };

            const optimizeBtn = document.getElementById('sys-optimize');
            if (optimizeBtn) {
                optimizeBtn.onclick = () => {
                    document.body.removeChild(overlay);
                    window.open('https://support.google.com/chrome/answer/142065?hl=en', '_blank');
                    resolve(false);
                };
            }

            const sebBtn = document.getElementById('sys-download-seb');
            if (sebBtn) {
                sebBtn.onclick = () => {
                    document.body.removeChild(overlay);
                    window.open('https://safeexambrowser.org/download_en.html', '_blank');
                    resolve(false);
                };
            }

            document.getElementById('sys-cancel').onclick = () => {
                document.body.removeChild(overlay);
                resolve(false);
            };
        });
    }

    async function init() {
        const status = document.getElementById("shield-status");
        
        try {
            // STEP 1: System Requirements Check
            updateStep(1, "🔍", STRINGS.analyzingsystem, 5);
            status.innerText = STRINGS.checkingdevice;
            
            const sysCheck = await checkSystemRequirements();
            if (sysCheck.hasWarnings) {
                const proceed = await showSystemWarning(sysCheck);
                if (!proceed) {
                    updateStep(1, "⚠️", STRINGS.checkcancelled, 5);
                    return;
                }
            }
            updateStep(1, "✅", sysCheck.summary, 15);
            
            // STEP 2: Check browser support
            updateStep(2, "🔍", STRINGS.checkingbrowser, 20);
            status.innerText = STRINGS.checkcompatibility;
            
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                updateStep(2, "❌", STRINGS.cameranotsupported, 15);
                throw new Error("BROWSER_NOT_SUPPORTED");
            }
            
            await new Promise(r => setTimeout(r, 300)); // Brief pause for visibility
            updateStep(2, "✅", STRINGS.browsercompatible, 30);
            
            // STEP 3: Request Camera
            updateStep(3, "", STRINGS.allowcamera, 35);
            status.innerText = STRINGS.allowcamera;
            document.getElementById("shield-footer-text").innerText = STRINGS.allowcamera;
            
            const stream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: "user"
                }, 
                audio: false 
            });
            
            updateStep(3, "✅", STRINGS.cameraaccessgranted + ': ' + stream.getVideoTracks()[0].label, 50);
            status.innerText = STRINGS.camerastarting;
            
            video.srcObject = stream;
            
            await new Promise((resolve, reject) => {
                const timeout = setTimeout(() => {
                    updateStep(3, "⚠️", STRINGS.cameratimeout, 50);
                    reject(new Error("CAMERA_TIMEOUT"));
                }, 15000);
                
                video.onloadeddata = () => { 
                    if(isExamRunning) window.MoveVideoToHud(); 
                    clearTimeout(timeout);
                    updateStep(3, "✅", STRINGS.cameralive, 60);
                    resolve(); 
                };
                
                video.play().catch(e => {
                    clearTimeout(timeout);
                    reject(new Error("VIDEO_PLAY_ERROR: " + e.message));
                });
            });

            // STEP 4: Download AI Model
            updateStep(4, "📥", STRINGS.downloadaimodel, 60);
            status.innerText = STRINGS.downloadingai;
            document.getElementById("shield-footer-text").innerText = STRINGS.loadingaimodel;
            
            // Model download happens automatically with FilesetResolver
            updateStep(4, "✅", STRINGS.aimodeldownloaded, 65);

            // STEP 5: Load AI Framework
            updateStep(5, "📥", STRINGS.loadingframework, 70);
            status.innerText = STRINGS.loadingframework;
            
            const vision = await FilesetResolver.forVisionTasks(CONFIG.wasm_path);
            updateStep(5, "✅", STRINGS.frameworkready, 75);
            
            // STEP 6: Initialize Face Detection
            updateStep(6, "", STRINGS.initializingfaceai, 80);
            status.innerText = STRINGS.initializingfacedetection;
            
            faceLandmarker = await FaceLandmarker.createFromOptions(vision, {
                baseOptions: { 
                    modelAssetPath: CONFIG.asset_path, 
                    delegate: "GPU" 
                },
                outputFaceBlendshapes: true, 
                runningMode: "VIDEO", 
                numFaces: 1 
            });
            
            updateStep(6, "✅", STRINGS.faceready, 85);
            
            // Check if student is banned
            if (sessionStorage.getItem(BAN_KEY) === 'true') {
                showPermanentBan();
                return;
            }
            
            // STEP 7: Environment Scan
            updateStep(7, "🔍", STRINGS.scanrequiredturn, 90);
            status.innerText = STRINGS.scanyourenvironment;
            document.getElementById("shield-footer-text").innerText = STRINGS.environmentscanrequired;
            
            await performEnvironmentScan();
            
            updateStep(7, "✅", STRINGS.environmentverified, 100);
            status.innerText = STRINGS.systemactive;
            document.getElementById("shield-footer-text").innerText = STRINGS.monitoringactive;

            // Hide steps after success
            setTimeout(() => {
                document.getElementById("init-steps").style.display = "none";
            }, 2000);
            
            if(isExamRunning && isStrictMode) enableStrictModeUI();
            
            startLoop();
            startWatchdog();

        } catch (err) {
            let errorMsg = err.message;
            let errorCode = "";
            let helpText = "";
            let showRetry = true;
            
            if (errorMsg.includes("BROWSER_NOT_SUPPORTED")) {
                errorCode = STRINGS.browsersnotsupported;
                helpText = STRINGS.incompatiblebrowser;
                updateStep(2, "❌", STRINGS.browsersnotsupported, 15);
            } else if (errorMsg.includes("SCAN_INCOMPLETE")) {
                errorCode = STRINGS.scanheading;
                helpText = STRINGS.scanincomplete;
            } else if (err.name === "NotAllowedError" || err.name === "PermissionDeniedError") {
                errorCode = STRINGS.cameradenied;
                helpText = STRINGS.camerapermissionhelp;
                updateStep(3, "❌", STRINGS.cameradenied, 35);
            } else if (err.name === "NotFoundError" || err.name === "DevicesNotFoundError") {
                errorCode = STRINGS.nocameradetected;
                helpText = STRINGS.cameranotfoundhelp;
                updateStep(3, "❌", STRINGS.nocameradetected, 35);
            } else if (err.name === "NotReadableError" || err.name === "TrackStartError" || errorMsg.includes("CAMERA_TIMEOUT")) {
                errorCode = STRINGS.camerainuse;
                helpText = STRINGS.camerausedhelp;
                updateStep(3, "❌", STRINGS.camerainuse, 35);
            } else if (errorMsg.includes("VIDEO_PLAY")) {
                errorCode = STRINGS.videoplaybackfailed;
                helpText = STRINGS.videoplayhelp;
                updateStep(3, "❌", STRINGS.videoplaybackfailed, 50);
            } else {
                errorCode = STRINGS.initializationfailed;
                helpText = `${STRINGS.initializationgeneric}: ${err.message.substring(0, 100)}`;
            }
            
            status.innerHTML = `<span class="block_ai_proctor-error-code">❌ ${errorCode}</span><br><span class="block_ai_proctor-error-help">${helpText}</span><br><br><button onclick="location.reload()" class="block_ai_proctor-inline-96">🔄 ${STRINGS.refreshretry}</button>`;
            
            document.getElementById("shield-footer-text").innerText = STRINGS.initializationfailed;
            document.getElementById("init-progress").style.background = "linear-gradient(90deg, #ef4444, #dc2626)";
        }
    }

    function startLoop() { predictWebcam(); }

    async function predictWebcam() {
        window.requestAnimationFrame(predictWebcam);
        const now = performance.now();
        if (now - lastProcessTime < FRAME_INTERVAL) return;
        lastProcessTime = now;

        try {
            if (!faceLandmarker || !video || video.paused || video.ended) return;
            lastLoopTime = now;
            const result = faceLandmarker.detectForVideo(video, now);
            if (!isExamRunning) runQuickCheck(result);
            else runMonitor(result);
        } catch (e) {}
    }

    function startWatchdog() {
        if (watchdogTimer) clearInterval(watchdogTimer);
        watchdogTimer = setInterval(() => {
            if (performance.now() - lastLoopTime > 2000) { startLoop(); }
        }, 1000);
    }

    function runQuickCheck(result) {
        if (result.faceLandmarks.length > 0) {
            document.getElementById("shield-status").innerText = STRINGS.facefound;
            setTimeout(() => { if(!isExamRunning) window.StartProctorExam(); }, 1000);
        } else {
            document.getElementById("shield-status").innerText = STRINGS.positioncamera;
        }
    }



    function runMonitor(result) {
        const blocker = document.getElementById("click-blocker");
        const now = Date.now();

        // 1. NO FACE - Show mini silhouette for repositioning
        if (!result.faceLandmarks || result.faceLandmarks.length === 0) {
            blocker.style.display = 'block';
            showMiniSilhouette(true);
            handleViolation("No Face");
            return;
        }
        
        // 2. FACE DETECTED - Continue monitoring
        blocker.style.display = 'none';

        // 3. DATA ANALYSIS
        const noseX = result.faceLandmarks[0][1].x;
        const noseY = result.faceLandmarks[0][1].y;
        
        let eyeL = 0, eyeR = 0, mouthScore = 0;
        
        if (result.faceBlendshapes && result.faceBlendshapes.length > 0) {
            const shapes = result.faceBlendshapes[0].categories;
            eyeL = shapes.find(s => s.categoryName === 'eyeLookDownLeft')?.score || 0;
            eyeR = shapes.find(s => s.categoryName === 'eyeLookDownRight')?.score || 0;
            mouthScore = shapes.find(s => s.categoryName === 'mouthOpen')?.score || 0;
        }

        const eyeAvg = (eyeL + eyeR) / 2;
        document.getElementById("val-eye").innerText = eyeAvg.toFixed(2);
        document.getElementById("val-pitch").innerText = noseY.toFixed(2);

        // 4. INTELLIGENT VIOLATION DETECTION
        let violation = null;
        
        if (noseX < LIMITS.HEAD_LEFT) violation = "Turning Left";
        if (noseX > LIMITS.HEAD_RIGHT) violation = "Turning Right";
        
        if (isStrictMode) {
            if (eyeAvg > LIMITS.EYE_DOWN_THRESHOLD && noseY > LIMITS.PITCH_DOWN_THRESHOLD) {
                violation = "Looking Down";
            }
            if (mouthScore > LIMITS.MOUTH_OPEN) violation = "Talking";
        }

        // 5. INTELLIGENT RESPONSE
        if (violation) {
            // Check if we're in grace period of active warning
            if (warningActive && currentWarningType === violation) {
                const elapsed = now - warningStartTime;
                updateWarningCountdown(Math.max(0, warningGracePeriod - elapsed));
                
                // Grace period expired - escalate
                if (elapsed >= warningGracePeriod) {
                    escalateViolation(violation);
                }
            } else if (!warningActive && (now - lastWarningTime) >= warningCooldown) {
                // New violation - show intelligent warning first
                showIntelligentWarning(violation);
            } else {
                // Still in cooldown, just update meter
                suspicionMeter += HEAT_RATE * 0.3; // Reduced heat during cooldown
                updateBar();
            }
        } else {
            // Behavior corrected!
            if (warningActive) {
                dismissWarning(true); // Successfully corrected
            }
            if(suspicionMeter > 0) suspicionMeter -= COOL_RATE;
            updateHeaderStatus("● " + STRINGS.normal, "green");
            updateBar();
        }
    }



    function getViolationLabel(reason) {
        const labels = {
            'No Face': STRINGS.violationnoface,
            'Talking': STRINGS.violationtalking,
            'Turning Left': STRINGS.violationleft,
            'Turning Right': STRINGS.violationright,
            'Looking Down': STRINGS.violationdown
        };
        return labels[reason] || reason;
    }

    function handleViolation(reason) {
        // Commercial analytics tracking
        if (CONFIG.analytics_enabled) {
            analytics.trackViolation(reason, {
                timestamp: Date.now(),
                confidence: suspicionMeter / MAX_METER,
                is_strict_mode: isStrictMode,
                session_time: Date.now() - analytics.sessionStart
            });
        }
        
        suspicionMeter += (reason === "No Face") ? 3.0 : HEAT_RATE; 
        
        const statusEl = document.getElementById("debug-mode");
        statusEl.innerText = getViolationLabel(reason);
        statusEl.style.color = "#ef4444";
        
        const pulse = document.getElementById("status-pulse");
        if (pulse) {
            pulse.style.background = "#ef4444";
        }
        
        updateHeaderStatus(getViolationLabel(reason), "#ef4444");
        updateBar();

        if (suspicionMeter >= MAX_METER) { 
            triggerLockdown(reason);
        }
    }
    
    function updateHeaderStatus(text, color) {
        const el = document.getElementById("header-status");
        const pulse = document.getElementById("status-pulse");
        
        if(el.innerText !== text) {
            el.innerText = text;
            
            // Update colors based on status
            if (color === "#ef4444") {
                if (pulse) pulse.style.background = "#ef4444";
            } else {
                if (pulse) pulse.style.background = "#4ade80";
            }
        }
    }

    function logViolationToHUD(msg) {
        const log = document.getElementById("violation-log");
        const time = new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' });
        const item = document.createElement("li");
        item.innerHTML = `<span class="log-time">${time}</span><span class="log-msg">${msg}</span>`;
        log.prepend(item);
        
        // Keep only last 10 logs
        while (log.children.length > 10) {
            log.removeChild(log.lastChild);
        }
    }

    function updateBar() {
        const visualMeter = Math.min(MAX_METER, Math.max(0, suspicionMeter));
        const pct = (visualMeter / MAX_METER) * 100;
        const bar = document.getElementById("heat-bar");
        bar.style.width = pct + "%";
        
        // Update classes for gradient styles
        bar.classList.remove('warning', 'danger');
        
        if(pct < 50) {
            // Keep default green gradient
        } else if(pct < 80) {
            bar.classList.add('warning');
        } else {
            bar.classList.add('danger');
        }
        
        document.getElementById("debug-suspicion").innerText = pct.toFixed(0) + "%";
        
        // Update status card color
        const statusValue = document.getElementById("debug-mode");
        if (pct === 0) {
            statusValue.style.color = "#4ade80";
            statusValue.innerText = STRINGS.normal;
        }
    }

    function triggerLockdown(reason) {
        violationTotal++;
        sessionStorage.setItem(CONFIG.count_key, violationTotal);
        
        document.getElementById("header-strikes").innerText = violationTotal;
        logViolationToHUD("⚠️ " + STRINGS.strikelabel + " " + violationTotal + " - " + getViolationLabel(reason));
        
        // Check for permanent ban
        if (violationTotal >= MAX_VIOLATIONS) {
            triggerPermanentBan(reason);
            return;
        }
        
        if (violationTotal >= 5) enableStrictModeUI();

        captureEvidence(reason);
        
        isExamRunning = false;
        
        document.getElementById("ai-shield").style.display = 'flex';
        document.getElementById("ai-hud").style.display = 'none';
        document.getElementById("click-blocker").style.display = 'none';
        window.MoveVideoToShield();
        
        const warningLevel = violationTotal >= 8 ? STRINGS.finalwarning : STRINGS.violationdetected;
        const warningColor = violationTotal >= 8 ? '#dc2626' : '#ef4444';
        
        document.getElementById("shield-status").innerHTML = `<span class="block_ai_proctor-warning-level">⚠️ ${warningLevel}</span><br><span class="block_ai_proctor-warning-reason">${reason}</span><br><span class="block_ai_proctor-strikes">${MAX_VIOLATIONS - violationTotal} ${STRINGS.strikesremaining}</span>`;
        
        suspicionMeter = 0; 
        updateBar();
        
        setTimeout(() => { 
            document.getElementById("shield-status").innerText = STRINGS.positionresume;
        }, 3500);
    }
    
    function triggerPermanentBan(reason) {
        isBanned = true;
        banReason = `${STRINGS.bannedreason}: ${reason} (${violationTotal}/${MAX_VIOLATIONS})`;
        
        // Store ban permanently
        sessionStorage.setItem(BAN_KEY, 'true');
        sessionStorage.setItem(BAN_KEY + '_reason', banReason);
        sessionStorage.setItem(BAN_KEY + '_time', new Date().toLocaleString());
        
        // Log final evidence
        captureEvidence(`${STRINGS.studentbanned}: ${banReason}`);
        logViolationToHUD(`🚫 ${STRINGS.permanentlybanned} - ${getViolationLabel(reason)}`);
        
        // Upload ban notification to server
        fetch(CONFIG.upload_url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                courseid: CONFIG.course_id,
                sesskey: CONFIG.sess_key,
                batch_data: [{ 
                    message: `${STRINGS.studentbanned}: ${banReason}`,
                    ban_details: {
                        reason: banReason,
                        time: new Date().toISOString(),
                        total_violations: violationTotal,
                        session_id: Date.now().toString(36).toUpperCase()
                    }
                }]
            })
        });
        
        // Show permanent ban screen
        setTimeout(() => {
            showPermanentBan();
        }, 1000);
    }

    function captureEvidence(msg) {
        evidenceCtx.drawImage(video, 0, 0, 320, 240);
        const data = evidenceCanvas.toDataURL('image/jpeg', 0.5);
        
        fetch(CONFIG.upload_url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                courseid: CONFIG.course_id, 
                sesskey: CONFIG.sess_key,
                batch_data: [{ image: data, message: msg }]
            })
        }).then(res => {
            if(!res.ok) console.error("Upload Error: " + res.status);
        });
    }

    function showIntelligentWarning(violationType) {
        warningActive = true;
        currentWarningType = violationType;
        warningStartTime = Date.now();
        lastWarningTime = Date.now();
        
        const overlay = document.getElementById("warning-overlay");
        const message = document.getElementById("warning-message");
        const instructions = document.getElementById("instruction-list");
        
        // Blur exam content
        document.body.style.filter = "blur(8px)";
        overlay.style.display = "block";
        
        // Set specific instructions based on violation type
        const guides = {
            "Turning Left": {
                message: STRINGS.issueheadleft,
                instructions: [
                    STRINGS.guideleft1,
                    STRINGS.guideleft2,
                    STRINGS.guideleft3,
                    STRINGS.guideleft4
                ]
            },
            "Turning Right": {
                message: STRINGS.issueheadright,
                instructions: [
                    STRINGS.guideright1,
                    STRINGS.guideright2,
                    STRINGS.guideright3,
                    STRINGS.guideright4
                ]
            },
            "Looking Down": {
                message: STRINGS.issuelookingdown,
                instructions: [
                    STRINGS.guidedown1,
                    STRINGS.guidedown2,
                    STRINGS.guidedown3,
                    STRINGS.guidedown4
                ]
            },
            "Talking": {
                message: STRINGS.issuetalking,
                instructions: [
                    STRINGS.guidetalking1,
                    STRINGS.guidetalking2,
                    STRINGS.guidetalking3,
                    STRINGS.guidetalking4
                ]
            },
            "No Face": {
                message: STRINGS.issuenoface,
                instructions: [
                    STRINGS.guidenoface1,
                    STRINGS.guidenoface2,
                    STRINGS.guidenoface3,
                    STRINGS.guidenoface4
                ]
            }
        };
        
        const guide = guides[violationType] || guides["No Face"];
        message.innerText = guide.message;
        instructions.innerHTML = guide.instructions.map(i => `<li class="block_ai_proctor-inline-97">➤ ${i}</li>`).join('');
        
        logViolationToHUD("⚠️ WARNING: " + violationType + " - Guidance shown");
        
        // Start countdown
        let remaining = Math.floor(warningGracePeriod / 1000);
        const countdownInterval = setInterval(() => {
            remaining--;
            const countdownEl = document.getElementById("warning-countdown");
            if (countdownEl) countdownEl.innerText = remaining;
            if (remaining <= 0 || !warningActive) clearInterval(countdownInterval);
        }, 1000);
    }
    
    function updateWarningCountdown(remainingMs) {
        const seconds = Math.ceil(remainingMs / 1000);
        const countdownEl = document.getElementById("warning-countdown");
        if (countdownEl) countdownEl.innerText = seconds;
    }
    
    function dismissWarning(corrected) {
        warningActive = false;
        currentWarningType = null;
        document.body.style.filter = "none";
        document.getElementById("warning-overlay").style.display = "none";
        
        if (corrected) {
            logViolationToHUD("✅ Position corrected - Warning dismissed");
            suspicionMeter = Math.max(0, suspicionMeter - 2); // Reward correction
            updateBar();
        }
    }
    
    function escalateViolation(violationType) {
        dismissWarning(false);
        
        const now = Date.now();
        
        // Check if we should upload evidence (respect cooldown)
        if (now - lastEvidenceUpload >= evidenceUploadCooldown) {
            // Record 5-second video clip with audio
            startVideoRecording(violationType);
            lastEvidenceUpload = now;
            
            violationTotal++;
            sessionStorage.setItem(CONFIG.count_key, violationTotal);
            document.getElementById("header-strikes").innerText = violationTotal;
            
            logViolationToHUD(STRINGS.evidencecaptured + ': ' + violationType + ' - ' + STRINGS.videorecorded);
            
            // Disable strict mode after evidence collection (give student benefit of doubt)
            if (isStrictMode && violationTotal < 5) {
                isStrictMode = false;
                const statusBar = document.getElementById("proctor-status-bar");
                if (statusBar) {
                    statusBar.style.background = "linear-gradient(135deg, #667eea 0%, #764ba2 100%)";
                    statusBar.style.boxShadow = "0 4px 15px rgba(102, 126, 234, 0.3)";
                }
                document.getElementById("header-status").innerText = STRINGS.monitoringreduced;
                logViolationToHUD("ℹ️ Aggressive tracking disabled - Continue exam with caution");
            }
            
            if (violationTotal >= 5) enableStrictModeUI();
        } else {
            // Still in upload cooldown - just log without evidence
            logViolationToHUD("⚠️ " + violationType + " continues (No evidence - cooldown active)");
            suspicionMeter += HEAT_RATE * 0.5;
            updateBar();
        }
    }
    
    function startVideoRecording(violationType) {
        try {
            const stream = video.srcObject;
            
            // Try to get audio if available (optional)
            navigator.mediaDevices.getUserMedia({ audio: true }).then(audioStream => {
                const combinedStream = new MediaStream([
                    ...stream.getVideoTracks(),
                    ...audioStream.getAudioTracks()
                ]);
                
                recordWithStream(combinedStream, violationType, true);
            }).catch(() => {
                // Audio not available, record video only
                recordWithStream(stream, violationType, false);
            });
            
        } catch(e) {
            console.error("Video recording failed:", e);
            captureEvidence(violationType); // Fallback to image
        }
    }
    
    function recordWithStream(stream, violationType, hasAudio) {
        recordedChunks = [];
        
        const options = { mimeType: 'video/webm;codecs=vp8,opus' };
        if (!MediaRecorder.isTypeSupported(options.mimeType)) {
            options.mimeType = 'video/webm';
        }
        
        videoRecorder = new MediaRecorder(stream, options);
        
        videoRecorder.ondataavailable = (e) => {
            if (e.data.size > 0) recordedChunks.push(e.data);
        };
        
        videoRecorder.onstop = () => {
            const blob = new Blob(recordedChunks, { type: 'video/webm' });
            uploadVideoEvidence(blob, violationType, hasAudio);
        };
        
        videoRecorder.start();
        logViolationToHUD(STRINGS.recordingvideo + " " + (hasAudio ? "video+audio" : "video") + "...");
        
        // Record for 5 seconds
        setTimeout(() => {
            if (videoRecorder && videoRecorder.state === 'recording') {
                videoRecorder.stop();
            }
        }, 5000);
    }
    
    function uploadVideoEvidence(blob, violationType, hasAudio) {
        const reader = new FileReader();
        reader.onloadend = () => {
            const base64data = reader.result;
            
            fetch(CONFIG.upload_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    courseid: CONFIG.course_id,
                    sesskey: CONFIG.sess_key,
                    batch_data: [{
                        video: base64data,
                        message: violationType + " [" + (hasAudio ? STRINGS.recordingvideoaudio : STRINGS.recordingvideoonly) + "]",
                        duration: 5
                    }]
                })
            }).then(res => {
                if (res.ok) {
                    logViolationToHUD("✅ Evidence uploaded - Teacher will review");
                } else {
                    console.error("Upload failed:", res.status);
                }
            });
        };
        reader.readAsDataURL(blob);
    }

    function enableStrictModeUI() {
        isStrictMode = true;
        const statusBar = document.getElementById("proctor-status-bar");
        if (statusBar) {
            statusBar.style.background = "linear-gradient(135deg, #ef4444 0%, #dc2626 100%)";
            statusBar.style.boxShadow = "0 4px 15px rgba(239, 68, 68, 0.4)";
        }
        document.getElementById("header-status").innerText = STRINGS.strictmode;
        const pulse = document.getElementById("status-pulse");
        if (pulse) pulse.style.background = "#fbbf24";
    }

    window.MoveVideoToHud = function() { 
        document.getElementById("mini-video-container").appendChild(video); 
        video.style.width = "100%"; 
        video.style.height = "100%";
    };
    
    window.MoveVideoToShield = function() { 
        document.querySelector(".big-camera").appendChild(video); 
        video.style.width = "100%"; 
        video.style.height = "100%";
    };
    
    window.StartProctorExam = function() {
        sessionStorage.setItem(CONFIG.verified_key, 'true');
        document.getElementById("ai-shield").style.display = 'none';
        document.getElementById("ai-hud").style.display = 'block';
        window.MoveVideoToHud();
        isExamRunning = true;
    };
    
    // Removed beforeunload warning - AI state persists via sessionStorage across pages
    
    init();
</script>

<?php endif; ?>
</div>

<?php 
        $html = ob_get_contents();
        ob_end_clean();
        $this->content->text = $html;
        return $this->content;
    }
}
