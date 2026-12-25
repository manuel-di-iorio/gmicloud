<div class="internal-page documentation-page">

  <!-- API Overview Card -->
  <div class="api-overview-card">
    <div class="api-overview-info">
      <div class="api-overview-item">
        <span class="api-overview-label">Base URL</span>
        <div class="api-overview-value">
          <code id="api-base-url"><?= htmlspecialchars($config["host"]) ?>/api/v1</code>
          <button class="api-overview-copy-btn" onclick="copyTextToClipboard('api-base-url', this)" data-tippy-content="Copia URL">
            <i class="far fa-copy"></i>
          </button>
        </div>
      </div>
      <div class="api-overview-item">
        <span class="api-overview-label">Request Format</span>
        <div class="api-overview-value">
          <code>application/x-www-form-urlencoded</code>
        </div>
      </div>
      <div class="api-overview-item">
        <span class="api-overview-label">Response Format</span>
        <div class="api-overview-value">
          <code>application/json</code>
        </div>
      </div>
    </div>
  </div>

  <?php
  // SDK engine selector: `?engine=` wins, then localStorage (client-side).
  $sdkEngines = ['gamemaker', 'godot', 'unity', 'unreal', 'python', 'javascript', 'node', 'rust', 'go', 'csharp', 'cpp', 'java'];
  $sdkEngine = (isset($_GET['engine']) && in_array($_GET['engine'], $sdkEngines, true)) ? $_GET['engine'] : 'gamemaker';

  // SECURITY TAB CONTENT
  ob_start();
  ?>
  <div class="security-card">
    <div class="security-icon-container">
      <i class="fas fa-shield-alt"></i>
    </div>
    <div>
      <p class="documentation-text !mb-0"><?= __('docs_security_text') ?></p>
    </div>
  </div>

  <div class="mt-6">
    <h6 class="documentation-example-title mb-3"><?= __('docs_security_how_title') ?></h6>
    <p class="documentation-text"><?= __('docs_security_how_text') ?></p>

    <div class="terminal-mockup mt-4">
      <div class="terminal-header">
        <span class="terminal-title"><?= __('docs_security_example_title') ?></span>
      </div>
      <div class="terminal-body code-block-wrapper">
        <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
          <i class="far fa-copy"></i>
        </button>
        <div class="code-block jsHigh">// <?= __('docs_security_example_comment') ?><br/>var data = "game=" + game_id + "&amp;leaderboardId=" + lb_id + "&amp;score=" + score + "&amp;player=" + base64_encode(player);<br/>var secret = "SECRET_DEL_GIOCO";<br/>var hash = sha1_string_utf8(data + secret);<br/><br/>// <?= __('docs_security_example_send') ?><br/>http_post_string(ENDPOINT + "/scores", data + "&amp;hash=" + hash);</div>
      </div>
    </div>

    <div class="mt-5">
      <h6 class="documentation-example-title mb-3"><?= __('docs_security_protected_title') ?></h6>
      <ul class="documentation-text ml-5 !leading-[1.8]">
        <li><?= __('docs_security_protected_1') ?></li>
        <li><?= __('docs_security_protected_2') ?></li>
        <li><?= __('docs_security_protected_3') ?></li>
        <li><?= __('docs_security_protected_4') ?></li>
      </ul>
    </div>
  </div>

  <div class="panel-info mt-6 !block !border-amber-500">
    <p class="mb-2"><i class="fas fa-exclamation-triangle mr-2 text-amber-500"></i><strong><?= __('docs_security_limitation_title') ?></strong></p>
    <p class="documentation-text !mb-0"><?= __('docs_security_limitation_text') ?></p>
  </div>
  <?php
  $securityContent = ob_get_clean();

  // ERRORS TAB CONTENT
  ob_start();
  ?>
  <div class="api-endpoint-grid">
    <div class="api-endpoint-left">
      <p class="documentation-text"><?= __('docs_errors_text') ?></p>
    </div>
    <div class="api-endpoint-right">
      <div class="terminal-mockup">
        <div class="terminal-header">
          <span class="terminal-title"><?= __('docs_errors_response_title') ?></span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
            <i class="far fa-copy"></i>
          </button>
          <div class="code-block jsHigh">{<br/>&nbsp;&nbsp;"message": "&lt;<?= __('docs_errors_msg_placeholder') ?>&gt;",<br/>&nbsp;&nbsp;"code": "&lt;<?= __('docs_errors_code_placeholder') ?>&gt;",<br/>&nbsp;&nbsp;"status": &lt;<?= __('docs_errors_status_placeholder') ?>&gt;<br/>}</div>
        </div>
      </div>
    </div>
  </div>

  <div class="panel-info mt-5">
    <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_errors_retry_info') ?></p>
  </div>
  <?php
  $errorsContent = ob_get_clean();

  // RESOURCES TAB CONTENT
  ob_start();
  ?>
  <div class="engine-switch" role="tablist" aria-label="<?= __('docs_sdk_engine_label') ?>">
    <?php
    // Only GameMaker is visible until each remaining SDK tab is tested.
    foreach ([
      'gamemaker' => 'GameMaker',
      // 'godot' => 'Godot',
      // 'unity' => 'Unity',
      // 'unreal' => 'Unreal Engine',
      // 'python' => 'Python',
      // 'javascript' => 'JavaScript',
      // 'node' => 'Node.js',
      // 'rust' => 'Rust',
      // 'go' => 'Go',
      // 'csharp' => 'C# / .NET',
      // 'cpp' => 'C++',
      // 'java' => 'Java',
    ] as $engineId => $engineLabel): ?>
      <button type="button" class="engine-switch__btn<?= $sdkEngine === $engineId ? ' is-active' : '' ?>" data-engine-btn="<?= $engineId ?>" aria-pressed="<?= $sdkEngine === $engineId ? 'true' : 'false' ?>">
        <span><?= $engineLabel ?></span>
      </button>
    <?php endforeach; ?>
  </div>

  <div class="engine-panel" data-engine-panel="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
  
  <div class="download-card mb-6">
    <div class="download-icon">
      <i class="fas fa-file-download"></i>
    </div>
    <h3 class="m-0 text-lg font-bold text-[var(--ds-color-content)]"><?= __('docs_resources_library') ?></h3>
    <p class="documentation-text !m-0 !text-[0.9em]"><?= __('docs_resources_desc') ?></p>
    <?= ui_button(__('docs_resources_download'), 'primary', 'md', ['icon' => 'fa fa-download', 'href' => '/sdk/GameMaker/sdk.yymps', 'attrs' => ['download' => ''], 'class' => '']) ?>
  </div>

  <div class="resources-grid">
    <div class="api-endpoint-right">
      <h6 class="documentation-example-title"><?= __('docs_sdk_quickstart_title') ?></h6>
      <div class="terminal-mockup">
        <div class="terminal-header">
          <span class="terminal-title">Create Event</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
            <i class="far fa-copy"></i>
          </button>
          <div class="code-block jsHigh">gmi_init(GAME_ID, "GAME_SECRET");</div>
        </div>
      </div>

      <div class="terminal-mockup mt-4">
        <div class="terminal-header">
          <span class="terminal-title">Async HTTP Event</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
            <i class="far fa-copy"></i>
          </button>
          <div class="code-block jsHigh">gmi_event_http(); // <?= __('docs_sdk_event_desc') ?></div>
        </div>
      </div>

      <h6 class="documentation-example-title mt-6"><?= __('docs_sdk_methods_title') ?></h6>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">gmi_login()</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <div class="code-block jsHigh">gmi_login(); // <?= __('docs_sdk_method_login') ?></div>
        </div>
      </div>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">gmi_logout()</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <div class="code-block jsHigh">gmi_logout(); // <?= __('docs_sdk_method_logout') ?></div>
        </div>
      </div>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">gmi_scores_send()</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <div class="code-block jsHigh">// <?= __('docs_sdk_scores_guest') ?><br/>gmi_scores_send({<br/>&nbsp;&nbsp;leaderboard_id: 30,<br/>&nbsp;&nbsp;player: "Harry",<br/>&nbsp;&nbsp;score: 5000,<br/>&nbsp;&nbsp;on_success: function(data) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;// <?= __('docs_sdk_scores_send_desc') ?><br/>&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message("Posizione: " + string(data.position));<br/>&nbsp;&nbsp;},<br/>&nbsp;&nbsp;on_error: function(err) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message("Errore: " + string(err));<br/>&nbsp;&nbsp;}<br/>});<br/><br/>// <?= __('docs_sdk_scores_auth') ?><br/>// <?= __('docs_sdk_scores_auth_desc') ?><br/>gmi_scores_send({<br/>&nbsp;&nbsp;leaderboard_id: 30,<br/>&nbsp;&nbsp;score: 5000<br/>});</div>
        </div>
      </div>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">gmi_scores_get_list()</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <div class="code-block jsHigh">gmi_scores_get_list({<br/>&nbsp;&nbsp;leaderboard_id: 30,<br/>&nbsp;&nbsp;on_success: function(data) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;// <?= __('docs_sdk_scores_list_desc') ?><br/>&nbsp;&nbsp;&nbsp;&nbsp;var scores = data.scores;<br/>&nbsp;&nbsp;&nbsp;&nbsp;var playerScore = data.playerScore;<br/>&nbsp;&nbsp;&nbsp;&nbsp;for (var i = 0; i < array_length(scores); i++) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message(scores[i].username + ": " + string(scores[i].score));<br/>&nbsp;&nbsp;&nbsp;&nbsp;}<br/>&nbsp;&nbsp;},<br/>&nbsp;&nbsp;on_error: function(err) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message("Errore: " + string(err));<br/>&nbsp;&nbsp;}<br/>});</div>
        </div>
      </div>

      <hr class="mb-6 mt-8 border-0 border-t border-solid border-[var(--ds-color-content-muted)] opacity-30">

      <h6 class="documentation-example-title mt-0"><?= __('docs_sdk_storage_title') ?></h6>
      <p class="documentation-text"><?= __('docs_sdk_storage_note') ?></p>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">gmi_game_storage_get()</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
            <i class="far fa-copy"></i>
          </button>
          <div class="code-block jsHigh">// <?= __('docs_sdk_storage_game_read_desc') ?><br/>gmi_game_storage_get({<br/>&nbsp;&nbsp;key: "season_config",<br/>&nbsp;&nbsp;on_success: function(data) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;var _items = data.items;<br/>&nbsp;&nbsp;&nbsp;&nbsp;if (array_length(_items) &gt; 0) show_debug_message(string(_items[0].value));<br/>&nbsp;&nbsp;},<br/>&nbsp;&nbsp;on_error: function(err) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message("Errore: " + string(err));<br/>&nbsp;&nbsp;}<br/>});</div>
        </div>
      </div>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">gmi_game_storage_set() / gmi_game_storage_delete()</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
            <i class="far fa-copy"></i>
          </button>
          <div class="code-block jsHigh">// <?= __('docs_sdk_storage_game_write_desc') ?><br/>gmi_game_storage_set({<br/>&nbsp;&nbsp;key: "season_config",<br/>&nbsp;&nbsp;value: { enabled: true, season: 4 },<br/>&nbsp;&nbsp;is_public: true,<br/>&nbsp;&nbsp;token: "gmi_...",<br/>&nbsp;&nbsp;on_success: function(data) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message("v" + string(data.item.version));<br/>&nbsp;&nbsp;},<br/>&nbsp;&nbsp;on_error: function(err) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message("Errore: " + string(err));<br/>&nbsp;&nbsp;}<br/>});<br/><br/>// <?= __('docs_sdk_storage_game_delete_desc') ?><br/>gmi_game_storage_delete({<br/>&nbsp;&nbsp;key: "season_config",<br/>&nbsp;&nbsp;token: "gmi_...",<br/>&nbsp;&nbsp;on_success: function(data) { show_debug_message("OK"); }<br/>});</div>
        </div>
      </div>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">gmi_player_storage_set() / get() / delete()</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
            <i class="far fa-copy"></i>
          </button>
          <div class="code-block jsHigh">// <?= __('docs_sdk_storage_player_set_desc') ?><br/>gmi_player_storage_set({<br/>&nbsp;&nbsp;key: "settings",<br/>&nbsp;&nbsp;value: { music: 0.5, lang: "it" },<br/>&nbsp;&nbsp;on_success: function(data) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message("Salvato");<br/>&nbsp;&nbsp;},<br/>&nbsp;&nbsp;on_error: function(err) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message("Errore: " + string(err));<br/>&nbsp;&nbsp;}<br/>});<br/><br/>// <?= __('docs_sdk_storage_player_get_desc') ?><br/>gmi_player_storage_get({<br/>&nbsp;&nbsp;on_success: function(data) {<br/>&nbsp;&nbsp;&nbsp;&nbsp;show_debug_message("Chiavi: " + string(data.count));<br/>&nbsp;&nbsp;}<br/>});<br/><br/>// <?= __('docs_sdk_storage_player_delete_desc') ?><br/>gmi_player_storage_delete({<br/>&nbsp;&nbsp;key: "settings"<br/>});</div>
        </div>
      </div>

      <p class="documentation-text mt-5"><?= __('docs_sdk_token_persist_desc') ?></p>

      <hr class="mb-6 mt-8 border-0 border-t border-solid border-[var(--ds-color-content-muted)] opacity-30">

      <h6 class="documentation-example-title mt-0"><?= __('docs_sdk_globals_title') ?></h6>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">global.GMI_PLAYER_LOGGED</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <div class="code-block jsHigh">// <?= __('docs_sdk_global_logged_desc') ?><br/>if (global.GMI_PLAYER_LOGGED) {<br/>&nbsp;&nbsp;show_debug_message("Loggato come " + global.GMI_PLAYER_USERNAME);<br/>}</div>
        </div>
      </div>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">global.GMI_PLAYER_USERNAME</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <div class="code-block jsHigh">// <?= __('docs_sdk_global_username_desc') ?><br/>var _name = global.GMI_PLAYER_USERNAME;</div>
        </div>
      </div>

      <div class="terminal-mockup mt-3">
        <div class="terminal-header">
          <span class="terminal-title">global.GMI_PLAYER_ID</span>
        </div>
        <div class="terminal-body code-block-wrapper">
          <div class="code-block jsHigh">// <?= __('docs_sdk_global_userid_desc') ?><br/>var _id = global.GMI_PLAYER_ID;</div>
        </div>
      </div>
    </div>
  </div>
  </div>

  <div class="engine-panel" data-engine-panel="godot"<?= $sdkEngine !== 'godot' ? ' hidden' : '' ?>>
    <div class="download-card mb-6">
      <div class="download-icon">
        <i class="fas fa-cube"></i>
      </div>
      <h3 class="m-0 text-lg font-bold text-[var(--ds-color-content)]"><?= __('docs_sdk_godot_title') ?></h3>
      <p class="documentation-text !m-0 !text-[0.9em]"><?= __('docs_sdk_godot_desc') ?></p>
      <?= ui_button(__('docs_sdk_download_godot'), 'primary', 'md', ['icon' => 'fa fa-download', 'href' => '/sdk/Godot/dist/gmi-cloud-godot-1.0.0.zip', 'attrs' => ['download' => ''], 'class' => '']) ?>
    </div>

    <div class="resources-grid">
      <div class="api-endpoint-left">
        <h6 class="documentation-example-title"><?= __('docs_sdk_godot_install_title') ?></h6>
        <p class="documentation-text"><?= __('docs_sdk_godot_install_steps') ?></p>
        
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">project.godot</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">[autoload]

GmiCloud="*res://addons/gmi_cloud/gmi_cloud.gd"</pre>
            </div>
          </div>
        <p class="documentation-text mt-4"><?= __('docs_sdk_godot_token_note') ?></p>
        <p class="documentation-text"><?= __('docs_sdk_godot_offline_note') ?></p>
      </div>

      <div class="api-endpoint-right">
        <h6 class="documentation-example-title"><?= __('docs_sdk_quickstart_title') ?></h6>
        
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Autoload</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">func _ready() -> void:
    GmiCloud.gmi_init(123, "YOUR_GAME_SECRET")
    # Use "localhost" as third argument for local development</pre>
            </div>
          </div>
        
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GmiCloud.gmi_scores_send()</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">var result := await GmiCloud.gmi_scores_send({
    "leaderboard_id": 30,
    "player": "Harry",
    "score": 5000,
})
if result.ok:
    print(result.data.position)</pre>
            </div>
          </div>

        <h6 class="documentation-example-title mt-6"><?= __('docs_sdk_methods_title') ?></h6>
        
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GmiCloud.gmi_login()</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">var session := await GmiCloud.gmi_login()
if session.ok:
    print(session.data.username)</pre>
            </div>
          </div>
        
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GmiCloud.gmi_scores_get_list()</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">var result := await GmiCloud.gmi_scores_get_list({
    "leaderboard_id": 30,
    "limit": 10,
})</pre>
            </div>
          </div>
        
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GmiCloud.gmi_sync_flush()</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">var result := await GmiCloud.gmi_sync_flush()
print(result.data.get("results", []))</pre>
            </div>
          </div>
        
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GmiCloud.player_logged_in</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">if GmiCloud.player_logged_in:
    print(GmiCloud.player_username)</pre>
            </div>
          </div>
      </div>
    </div>
  </div>

  <div class="engine-panel" data-engine-panel="unity"<?= $sdkEngine !== 'unity' ? ' hidden' : '' ?>>
    <div class="download-card mb-6">
      <div class="download-icon">
        <i class="fas fa-cube"></i>
      </div>
      <h3 class="m-0 text-lg font-bold text-[var(--ds-color-content)]"><?= __('docs_sdk_unity_title') ?></h3>
      <p class="documentation-text !m-0 !text-[0.9em]"><?= __('docs_sdk_unity_desc') ?></p>
      <?= ui_button(__('docs_sdk_download_unity'), 'primary', 'md', ['icon' => 'fa fa-download', 'href' => '/sdk/Unity/dist/gmi-cloud-unity-1.0.0.zip', 'attrs' => ['download' => ''], 'class' => '']) ?>
    </div>

    <div class="resources-grid">
      <div class="api-endpoint-left">
        <h6 class="documentation-example-title"><?= __('docs_sdk_install_title') ?></h6>
        <p class="documentation-text"><?= __('docs_sdk_unity_install_steps') ?></p>
        <p class="documentation-text mt-4"><?= __('docs_sdk_unity_token_note') ?></p>
      </div>

      <div class="api-endpoint-right">
        <h6 class="documentation-example-title"><?= __('docs_sdk_quickstart_title') ?></h6>
        <div class="terminal-mockup">
          <div class="terminal-header"><span class="terminal-title">MonoBehaviour</span></div>
          <div class="terminal-body code-block-wrapper">
            <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice"><i class="far fa-copy"></i></button>
            <pre class="code-block engine-code" data-lang="csharp">var client = gameObject.AddComponent&lt;GmiCloudClient&gt;();
client.Initialize(123, "YOUR_GAME_SECRET");</pre>
          </div>
        </div>

        <div class="terminal-mockup mt-3">
          <div class="terminal-header"><span class="terminal-title">GmiCloudClient.SendScore()</span></div>
          <div class="terminal-body code-block-wrapper">
            <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice"><i class="far fa-copy"></i></button>
            <pre class="code-block engine-code" data-lang="csharp">client.SendScore(new GmiScoreOptions {
    LeaderboardId = 30,
    Player = "Harry",
    Score = 5000,
}, response =&gt; {
    if (response.Ok) Debug.Log(response.Data["position"]);
});</pre>
          </div>
        </div>

        <h6 class="documentation-example-title mt-6"><?= __('docs_sdk_methods_title') ?></h6>
        <div class="terminal-mockup">
          <div class="terminal-header"><span class="terminal-title">GmiCloudClient.GetScores()</span></div>
          <div class="terminal-body code-block-wrapper">
            <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice"><i class="far fa-copy"></i></button>
            <pre class="code-block engine-code" data-lang="csharp">client.GetScores(new GmiListOptions {
    LeaderboardId = 30,
    Limit = 10,
}, response =&gt; { /* response.Data["scores"] */ });</pre>
          </div>
        </div>

        <div class="terminal-mockup mt-3">
          <div class="terminal-header"><span class="terminal-title">GmiCloudClient.Login()</span></div>
          <div class="terminal-body code-block-wrapper">
            <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice"><i class="far fa-copy"></i></button>
            <pre class="code-block engine-code" data-lang="csharp">client.Login(response =&gt; {
    if (response.Ok) Debug.Log(client.Username);
});</pre>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="engine-panel" data-engine-panel="unreal"<?= $sdkEngine !== 'unreal' ? ' hidden' : '' ?>>
    <div class="download-card mb-6">
      <div class="download-icon">
        <i class="fas fa-cube"></i>
      </div>
      <h3 class="m-0 text-lg font-bold text-[var(--ds-color-content)]"><?= __('docs_sdk_unreal_title') ?></h3>
      <p class="documentation-text !m-0 !text-[0.9em]"><?= __('docs_sdk_unreal_desc') ?></p>
      <?= ui_button(__('docs_sdk_download_unreal'), 'primary', 'md', ['icon' => 'fa fa-download', 'href' => '/sdk/Unreal/dist/gmi-cloud-unreal-1.0.0.zip', 'attrs' => ['download' => ''], 'class' => '']) ?>
    </div>

    <div class="resources-grid">
      <div class="api-endpoint-left">
        <h6 class="documentation-example-title"><?= __('docs_sdk_install_title') ?></h6>
        <p class="documentation-text"><?= __('docs_sdk_unreal_install_steps') ?></p>
        <p class="documentation-text mt-3"><?= __('docs_sdk_unreal_code_note') ?></p>
        <p class="documentation-text mt-4"><?= __('docs_sdk_unreal_token_note') ?></p>
      </div>

      <div class="api-endpoint-right">
        <h6 class="documentation-example-title"><?= __('docs_sdk_quickstart_title') ?></h6>
        <div class="terminal-mockup">
          <div class="terminal-header"><span class="terminal-title">GameMode BeginPlay</span></div>
          <div class="terminal-body code-block-wrapper">
            <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice"><i class="far fa-copy"></i></button>
            <pre class="code-block engine-code" data-lang="cpp">UGMICloudSubsystem* Cloud = GetGameInstance()-&gt;GetSubsystem&lt;UGMICloudSubsystem&gt;();
Cloud-&gt;ConfigureWithCredentials(123, TEXT("YOUR_GAME_SECRET"), TEXT("localhost"));</pre>
          </div>
        </div>

        <div class="terminal-mockup mt-3">
          <div class="terminal-header"><span class="terminal-title">SendScore()</span></div>
          <div class="terminal-body code-block-wrapper">
            <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice"><i class="far fa-copy"></i></button>
            <pre class="code-block engine-code" data-lang="cpp">UFUNCTION()
void AMyGameMode::OnScoreResponse(const FGMICloudResponse&amp; Response);

FGMICloudResponseDelegate OnScore;
OnScore.BindDynamic(this, &amp;AMyGameMode::OnScoreResponse);
Cloud-&gt;SendScore(30, 5000.0f, TEXT("Harry"), TEXT(""), TEXT("higher"), OnScore);</pre>
          </div>
        </div>

        <h6 class="documentation-example-title mt-6"><?= __('docs_sdk_methods_title') ?></h6>
        <div class="terminal-mockup">
          <div class="terminal-header"><span class="terminal-title">GetScores() / Login()</span></div>
          <div class="terminal-body code-block-wrapper">
            <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice"><i class="far fa-copy"></i></button>
            <pre class="code-block engine-code" data-lang="cpp">FGMICloudResponseDelegate OnScores;
OnScores.BindDynamic(this, &amp;AMyGameMode::OnScoresResponse);
Cloud-&gt;GetScores(30, 10, 0, TEXT(""), OnScores);

FGMICloudResponseDelegate OnLogin;
OnLogin.BindDynamic(this, &amp;AMyGameMode::OnLoginResponse);
Cloud-&gt;Login(OnLogin);</pre>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php
  $languageSdks = require __DIR__ . '/sdk-languages.php';
  foreach ($languageSdks as $languageId => $languageSdk): ?>
    <div class="engine-panel" data-engine-panel="<?= $languageId ?>"<?= $sdkEngine !== $languageId ? ' hidden' : '' ?>>
      <div class="download-card mb-6">
        <div class="download-icon">
          <i class="fas fa-code"></i>
        </div>
        <h3 class="m-0 text-lg font-bold text-[var(--ds-color-content)]"><?= htmlspecialchars($languageSdk['title'], ENT_QUOTES, 'UTF-8') ?></h3>
        <p class="documentation-text !m-0 !text-[0.9em]"><?= htmlspecialchars($languageSdk['desc'], ENT_QUOTES, 'UTF-8') ?></p>
        <?= ui_button(__('docs_sdk_download_lang'), 'primary', 'md', ['icon' => 'fa fa-download', 'href' => $languageSdk['zip'], 'attrs' => ['download' => ''], 'class' => '']) ?>
      </div>

      <div class="resources-grid">
        <div class="api-endpoint-left">
          <h6 class="documentation-example-title"><?= __('docs_sdk_install_title') ?></h6>
          <p class="documentation-text"><?= htmlspecialchars($languageSdk['install'], ENT_QUOTES, 'UTF-8') ?></p>
          <p class="documentation-text mt-4"><?= htmlspecialchars($languageSdk['token_note'] ?? __('docs_sdk_lang_token_note'), ENT_QUOTES, 'UTF-8') ?></p>
          <p class="documentation-text"><?= __('docs_sdk_lang_offline_note') ?></p>
        </div>

        <div class="api-endpoint-right">
          <h6 class="documentation-example-title"><?= __('docs_sdk_quickstart_title') ?></h6>
          <?php foreach ($languageSdk['snippets'] as $snippetIndex => $snippet): ?>
            <div class="terminal-mockup<?= $snippetIndex > 0 ? ' mt-3' : '' ?>">
              <div class="terminal-header"><span class="terminal-title"><?= htmlspecialchars($snippet['title'], ENT_QUOTES, 'UTF-8') ?></span></div>
              <div class="terminal-body code-block-wrapper">
                <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice"><i class="far fa-copy"></i></button>
                <pre class="code-block engine-code" data-lang="<?= $snippet['lang'] ?>"><?= htmlspecialchars($snippet['code'], ENT_QUOTES, 'UTF-8') ?></pre>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <?php
  $resourcesContent = ob_get_clean();

  // ENDPOINTS TAB CONTENT
  ob_start();
  ?>
  <div class="panel-info mb-6">
    <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_api_advanced_banner') ?></p>
  </div>

  <p class="documentation-text font-semibold mb-4"><?= __('docs_subtitle') ?></p>

  <!-- POST /scores Accordion -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--post">POST</span><span class="font-mono font-semibold">/scores</span></div>';
  ob_start();
  ?>
      
      <div class="api-endpoint-grid">
        <div class="api-endpoint-left">
          <div class="api-params-title"><?= __('docs_params_title') ?></div>
          
          <div class="api-params-list">
            <!-- game -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">game</span>
                <span class="api-param-type">int</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_game_id') ?>
              </div>
            </div>
            
            <!-- leaderboardId -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">leaderboardId</span>
                <span class="api-param-type">int</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_lb_id') ?><br/><span class="text-xs opacity-70"><?= __('docs_param_lb_id_legacy') ?></span>
              </div>
            </div>
            
            <!-- score -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">score</span>
                <span class="api-param-type">float</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_score') ?>
              </div>
            </div>
            
            <!-- player -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">player</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_player') ?>
              </div>
            </div>
            
            <!-- hash -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">hash</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <code class="inline-code">sha1("game=" + game_id + "&amp;leaderboardId=" + leaderboardId + "&amp;score=" + score + "&amp;player=" + player + secret)</code>
              </div>
            </div>
            
            <!-- tags -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">tags</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_tags') ?>
              </div>
            </div>

            <!-- insertMode -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">insertMode</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_insert_mode') ?>
              </div>
            </div>
            
            <!-- data -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">data</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_data') ?>
              </div>
            </div>
            
            <!-- env -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">env</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_env') ?>
              </div>
            </div>

            <!-- token -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">token</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_token_desc') ?>
              </div>
            </div>
          </div>

          <div class="panel-info">
            <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_note_add') ?></p>
          </div>
        </div>

        <div class="api-endpoint-right">
          <h6 class="documentation-example-title"><?= __('docs_response') ?></h6>

          <div class="-mt-2 mb-4 px-1 text-[0.82em] leading-6 text-[var(--ds-color-content-muted)]">
            // <?= __('docs_comment_score_action') ?><br/>
            // <?= __('docs_comment_position') ?>
          </div>

          
          <h6 class="documentation-example-title">cURL</h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Shell</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="bash">curl -X POST "<?= $config["host"] ?>/api/v1/scores" \
  --data-urlencode "game=123" \
  --data-urlencode "leaderboardId=30" \
  --data-urlencode "score=5000" \
  --data-urlencode "player=$(printf 'Harry' | base64)" \
  --data-urlencode "hash=HASH"</pre>
            </div>
          </div>

          <div data-engine-example="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
          <h6 class="documentation-example-title"><?= __('docs_example_gms') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GameMaker Integration</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">var points = 100; // <?= __('docs_code_points') ?><br/>var player = "Harry"; // <?= __('docs_code_player') ?><br/>var data = "game=ID&amp;leaderboardId=ID_LEADERBOARD&amp;score=" + string(points) + "&amp;player=" + base64_encode(player);<br/>var secret = "SECRET_DEL_GIOCO"; // <?= __('docs_code_secret') ?><br/>var hash = "&amp;hash=" + sha1_string_utf8(data + secret);<br/>http_post_string("<?= $baseApiPath ?>/scores", data + hash);</div>
            </div>
          </div>
          </div>

          <div data-engine-example="godot"<?= $sdkEngine !== 'godot' ? ' hidden' : '' ?>>
          <h6 class="documentation-example-title mt-4"><?= __('docs_example_godot') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GDScript</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">var result := await GmiCloud.gmi_scores_send({
    "leaderboard_id": 30,
    "player": "Harry",
    "score": 5000,
})
if result.ok:
    print(result.data.position)</pre>
            </div>
          </div>
          </div>
        </div>
      </div>

  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- GET /scores Accordion -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--get">GET</span><span class="font-mono font-semibold">/scores</span></div>';
  ob_start();
  ?>
      
      <div class="api-endpoint-grid">
        <div class="api-endpoint-left">
          <div class="api-params-title"><?= __('docs_params_query') ?></div>
          
          <div class="api-params-list">
            <!-- game -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">game</span>
                <span class="api-param-type">int</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_game_id') ?>
              </div>
            </div>
            
            <!-- leaderboardId -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">leaderboardId</span>
                <span class="api-param-type">int</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_lb_id') ?><br/><span class="text-xs opacity-70"><?= __('docs_param_lb_id_legacy') ?></span>
              </div>
            </div>

            <!-- hash -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">hash</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_hash') ?>
              </div>
            </div>
            
            <!-- tags -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">tags</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_tags') ?>
              </div>
            </div>
            
            <!-- page -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">page</span>
                <span class="api-param-type">int</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_page') ?>
              </div>
            </div>
            
            <!-- limit -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">limit</span>
                <span class="api-param-type">int</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_limit') ?>
              </div>
            </div>
            
            <!-- order -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">order</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_order') ?>
              </div>
            </div>
            
            <!-- player -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">player</span>
                <span class="api-param-type">int | string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_player') ?>
              </div>
            </div>
            
            <!-- startTime -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">startTime</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_start') ?>
              </div>
            </div>
            
            <!-- endTime -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">endTime</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_end') ?>
              </div>
            </div>
            
            <!-- includePlayer -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">includePlayer</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_include_player') ?>
              </div>
            </div>
            
            <!-- env -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">env</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_list_env') ?>
              </div>
            </div>

            <!-- token -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">token</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--optional">optional</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_token_list_desc') ?>
              </div>
            </div>
          </div>
        </div>
        
        <div class="api-endpoint-right">
          <h6 class="documentation-example-title"><?= __('docs_response_example') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Response payload</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">{<br/>&nbsp;&nbsp;"status": 200,<br/>&nbsp;&nbsp;"scores": [<br/>&nbsp;&nbsp;&nbsp;&nbsp;{ "player_id": 130, "username": "Freank", "score": 2000, "created_at": "2020-05-03 08:58:12" },<br/>&nbsp;&nbsp;&nbsp;&nbsp;{ "player_id": 54, "username": "Jak", "score": 1200, "created_at": "2020-05-04 22:20:20" }<br/>&nbsp;&nbsp;],<br/>&nbsp;&nbsp;"limit": 10,<br/>&nbsp;&nbsp;"page": 0,<br/>&nbsp;&nbsp;"count": 13,<br/>&nbsp;&nbsp;"pages": 2,<br/>&nbsp;&nbsp;"playerScore": {<br/>&nbsp;&nbsp;&nbsp;&nbsp;"player_id": 75,<br/>&nbsp;&nbsp;&nbsp;&nbsp;"username": "Rolando",<br/>&nbsp;&nbsp;&nbsp;&nbsp;"score": 1000,<br/>&nbsp;&nbsp;&nbsp;&nbsp;"position": 1<br/>&nbsp;&nbsp;}<br/>}</div>
            </div>
          </div>

          <div class="-mt-2 mb-4 px-1 text-[0.82em] leading-6 text-[var(--ds-color-content-muted)]">
            // <?= __('docs_note1') ?><br/>
            // <?= __('docs_note2') ?><br/>
            // <?= __('docs_note_list_pagination') ?>
          </div>

          
          <h6 class="documentation-example-title">cURL</h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Shell</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="bash">curl -G "<?= $config["host"] ?>/api/v1/scores" \
  --data-urlencode "game=123" \
  --data-urlencode "leaderboardId=30" \
  --data-urlencode "limit=10" \
  --data-urlencode "hash=HASH"</pre>
            </div>
          </div>

          <div data-engine-example="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
          <h6 class="documentation-example-title"><?= __('docs_example_gms2') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Create Event</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">// <?= __('docs_code_create_comment') ?><br/>// <?= __('docs_code_request_comment') ?><br/>scores = noone;<br/>getScores = http_get("<?= $baseApiPath ?>/scores?game=ID");</div>
            </div>
          </div>

          <div class="terminal-mockup mt-4">
            <div class="terminal-header">
              <span class="terminal-title">Async HTTP Event</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">// <?= __('docs_code_async_comment') ?><br/>if (async_load[? "id"] == getScores &amp;&amp; async_load[? "status"] == 0) {<br/>&nbsp;&nbsp;var result = json_decode(async_load[? "result"]);<br/>&nbsp;&nbsp;scores = result[? "scores"];<br/>}</div>
            </div>
          </div>
          </div>

          <div data-engine-example="godot"<?= $sdkEngine !== 'godot' ? ' hidden' : '' ?>>
          <h6 class="documentation-example-title mt-4"><?= __('docs_example_godot') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GDScript</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">var result := await GmiCloud.gmi_scores_get_list({
    "leaderboard_id": 30,
    "limit": 10,
})
for row in result.data.get("scores", []):
    print(row.username, ": ", row.score)</pre>
            </div>
          </div>
          </div>
        </div>
      </div>

  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- POST /sync Accordion -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--post">POST</span><span class="font-mono font-semibold">/sync</span></div>';
  ob_start();
  ?>
      
      <div class="api-endpoint-grid">
        <div class="api-endpoint-left">
          <div class="api-params-title"><?= __('docs_params_title') ?></div>
          
          <div class="api-params-list">
            <!-- operations -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">operations</span>
                <span class="api-param-type">array</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_sync_operations') ?>
              </div>
            </div>

            <!-- operations[].op_id -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">operations[].op_id</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_sync_op_id') ?>
              </div>
            </div>

            <!-- operations[].type -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">operations[].type</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_sync_type') ?>
              </div>
            </div>

            <!-- operations[].payload -->
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">operations[].payload</span>
                <span class="api-param-type">object</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc">
                <?= __('docs_param_sync_payload') ?>
              </div>
            </div>
          </div>

          <div class="panel-info">
            <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_note_sync') ?></p>
          </div>
        </div>

        <div class="api-endpoint-right">
          <h6 class="documentation-example-title"><?= __('docs_response') ?></h6>

          <div class="-mt-2 mb-4 px-1 text-[0.82em] leading-6 text-[var(--ds-color-content-muted)]">
            // <?= __('docs_sync_response_comment') ?>
          </div>

          
          <h6 class="documentation-example-title">cURL</h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Shell</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="bash">curl -X POST "<?= $config["host"] ?>/api/v1/sync" \
  -H "Content-Type: application/json" \
  -d '{"operations":[{"op_id":"op_1","type":"score.submit","payload":{"game":123,"leaderboardId":30,"score":5000,"player":"SGFycnk=","hash":"HASH"}}]}'</pre>
            </div>
          </div>

          <div data-engine-example="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
          <h6 class="documentation-example-title"><?= __('docs_example_gms') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GameMaker Integration</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">// <?= __('docs_sync_sdk_example_comment') ?><br/>var _body = {<br/>&nbsp;&nbsp;operations: [{<br/>&nbsp;&nbsp;&nbsp;&nbsp;op_id: "a1b2c3d4-...",<br/>&nbsp;&nbsp;&nbsp;&nbsp;type: "score.submit",<br/>&nbsp;&nbsp;&nbsp;&nbsp;payload: {<br/>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;game: GAME_ID,<br/>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;score: 5000,<br/>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;player: base64_encode("Harry"),<br/>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;hash: "..."<br/>&nbsp;&nbsp;&nbsp;&nbsp;}<br/>&nbsp;&nbsp;}]<br/>};<br/>http_request("<?= $baseApiPath ?>/sync", "POST", json_stringify(_body));</div>
            </div>
          </div>
          </div>

          <div data-engine-example="godot"<?= $sdkEngine !== 'godot' ? ' hidden' : '' ?>>
          <h6 class="documentation-example-title mt-4"><?= __('docs_example_godot') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">GDScript</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <pre class="code-block engine-code" data-lang="gdscript">var result := await GmiCloud.gmi_sync_flush()
print(result.data.get("results", []))</pre>
            </div>
          </div>
          </div>
        </div>
      </div>

  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- Autenticazione Player -->
  <div class="mt-10">
    <h6 class="documentation-example-title mb-2 !text-[1.1em]"><i class="fas fa-key mr-2"></i><?= __('docs_auth_flow_title') ?></h6>
    <p class="documentation-text mb-4"><?= __('docs_auth_intro') ?></p>
  </div>

  <!-- POST /player-auth/sessions -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--post">POST</span><span class="font-mono font-semibold">/player-auth/sessions</span></div>';
  ob_start();
  ?>
      <div class="api-endpoint-grid">
        <div class="api-endpoint-left">
          <p class="documentation-text"><strong><?= __('docs_auth_step1_title') ?></strong></p>
          <p class="documentation-text"><?= __('docs_auth_step1_desc') ?></p>
          <div class="panel-info mt-4">
            <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_auth_no_body') ?></p>
          </div>
        </div>
        <div class="api-endpoint-right">
          <h6 class="documentation-example-title"><?= __('docs_response_example') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Response</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">{<br/>&nbsp;&nbsp;"status": 200,<br/>&nbsp;&nbsp;"session_token": "a1b2c3d4... (64 caratteri hex)"<br/>}</div>
            </div>
          </div>
          <h6 class="documentation-example-title mt-4">cURL</h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Shell</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">curl -X POST "<?= $config["host"] ?>/player-auth/sessions"</div>
            </div>
          </div>
        </div>
      </div>

  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- GET /player-auth/discord/login -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--get">GET</span><span class="font-mono font-semibold">/player-auth/discord/login?session={token}</span></div>';
  ob_start();
  ?>
      <div class="api-endpoint-grid">
        <div class="api-endpoint-left">
          <p class="documentation-text"><strong><?= __('docs_auth_step2_title') ?></strong></p>
          <p class="documentation-text"><?= __('docs_auth_step2_desc') ?></p>
          <div class="api-params-title mt-4"><?= __('docs_params_query') ?></div>
          <div class="api-params-list">
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">session</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc"><?= __('docs_auth_session_from_prev') ?></div>
            </div>
          </div>
          <div class="panel-info mt-4">
            <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_auth_redirect_info') ?></p>
          </div>
        </div>
        <div class="api-endpoint-right">
          <h6 class="documentation-example-title">Redirect URL</h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Browser redirect</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh"><?= $config["host"] ?>/player-auth/discord/login?session=a1b2c3d4...<br/><br/>// <?= __('docs_auth_browser_redirect') ?><br/>// <?= __('docs_auth_after_login') ?></div>
            </div>
          </div>
        </div>
      </div>

  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- GET /player-auth/sessions/{token} -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--get">GET</span><span class="font-mono font-semibold">/player-auth/sessions/{token}</span></div>';
  ob_start();
  ?>
      <div class="api-endpoint-grid">
        <div class="api-endpoint-left">
          <p class="documentation-text"><strong><?= __('docs_auth_step3_title') ?></strong></p>
          <p class="documentation-text"><?= __('docs_auth_step3_desc') ?></p>
          <div class="api-params-title mt-4"><?= __('docs_params_query') ?></div>
          <div class="api-params-list">
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">{token}</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc"><?= __('docs_auth_session_from_1') ?></div>
            </div>
          </div>
          <div class="panel-info mt-4">
            <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_auth_session_expire') ?></p>
          </div>
        </div>
        <div class="api-endpoint-right">
          <h6 class="documentation-example-title"><?= __('docs_auth_waiting_login') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Response (not yet logged)</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">{<br/>&nbsp;&nbsp;"status": 200,<br/>&nbsp;&nbsp;"logged": false<br/>}</div>
            </div>
          </div>

          <h6 class="documentation-example-title mt-4"><?= __('docs_auth_login_done') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Response (logged in)</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">{<br/>&nbsp;&nbsp;"status": 200,<br/>&nbsp;&nbsp;"logged": true,<br/>&nbsp;&nbsp;"token": "eyJ0eXAiOiJKV1Qi...",<br/>&nbsp;&nbsp;"username": "PlayerName",<br/>&nbsp;&nbsp;"user_id": 42<br/>}</div>
            </div>
          </div>

          <h6 class="documentation-example-title mt-4">cURL</h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Shell</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">curl "<?= $config["host"] ?>/player-auth/sessions/a1b2c3d4..."</div>
            </div>
          </div>
        </div>
      </div>

  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- GET /player-auth/tokens/{token} -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--get">GET</span><span class="font-mono font-semibold">/player-auth/tokens/{token}?game={game}</span></div>';
  ob_start();
  ?>
      <div class="api-endpoint-grid">
        <div class="api-endpoint-left">
          <p class="documentation-text"><strong><?= __('docs_auth_step4_title') ?></strong></p>
          <p class="documentation-text"><?= __('docs_auth_step4_desc') ?></p>
          <div class="api-params-title mt-4"><?= __('docs_params_query') ?></div>
          <div class="api-params-list">
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">{token}</span>
                <span class="api-param-type">string</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc"><?= __('docs_auth_saved_token') ?></div>
            </div>
            <div class="api-param-row">
              <div class="api-param-header">
                <span class="api-param-name">game</span>
                <span class="api-param-type">int</span>
                <span class="api-param-badge api-param-badge--required">required</span>
              </div>
              <div class="api-param-desc"><?= __('docs_auth_game_id_desc') ?></div>
            </div>
          </div>
          <div class="panel-info mt-4">
            <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_auth_token_persist_desc') ?></p>
          </div>
        </div>
        <div class="api-endpoint-right">
          <h6 class="documentation-example-title"><?= __('docs_auth_token_valid') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Response (valid)</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">{<br/>&nbsp;&nbsp;"status": 200,<br/>&nbsp;&nbsp;"valid": true,<br/>&nbsp;&nbsp;"approved": true,<br/>&nbsp;&nbsp;"token": "eyJ0eXAiOiJKV1Qi... <?= __('docs_auth_token_updated') ?>",<br/>&nbsp;&nbsp;"username": "PlayerName",<br/>&nbsp;&nbsp;"user_id": 42<br/>}</div>
            </div>
          </div>

          <h6 class="documentation-example-title mt-4"><?= __('docs_auth_token_valid_ban') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Response (with game param)</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">{<br/>&nbsp;&nbsp;"status": 200,<br/>&nbsp;&nbsp;"valid": true,<br/>&nbsp;&nbsp;"approved": true,<br/>&nbsp;&nbsp;"is_banned": false,<br/>&nbsp;&nbsp;"token": "...",<br/>&nbsp;&nbsp;"username": "PlayerName",<br/>&nbsp;&nbsp;"user_id": 42<br/>}</div>
            </div>
          </div>

          <h6 class="documentation-example-title mt-4"><?= __('docs_auth_token_invalid') ?></h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Response (invalid)</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">{<br/>&nbsp;&nbsp;"status": 200,<br/>&nbsp;&nbsp;"valid": false<br/>}</div>
            </div>
          </div>

          <h6 class="documentation-example-title mt-4">cURL</h6>
          <div class="terminal-mockup">
            <div class="terminal-header">
              <span class="terminal-title">Shell</span>
            </div>
            <div class="terminal-body code-block-wrapper">
              <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
                <i class="far fa-copy"></i>
              </button>
              <div class="code-block jsHigh">curl "<?= $config["host"] ?>/player-auth/tokens/eyJ0eXAiOiJKV1Qi...?game=1"<br/><br/>// <?= __('docs_code_secret') ?>:<br/>curl "<?= $config["host"] ?>/player-auth/tokens/...?game=1"</div>
            </div>
          </div>
        </div>
      </div>

  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <div class="panel-info mt-4">
    <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_auth_note_player') ?></p>
  </div>

  <!-- Storage endpoints -->
  <?php
  $storageParamRow = function (string $name, string $type, string $badge, string $desc): string {
    return '<div class="api-param-row"><div class="api-param-header">'
      . '<span class="api-param-name">' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</span>'
      . '<span class="api-param-type">' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '</span>'
      . '<span class="api-param-badge api-param-badge--' . $badge . '">' . $badge . '</span>'
      . '</div><div class="api-param-desc">' . htmlspecialchars($desc, ENT_QUOTES, 'UTF-8') . '</div></div>';
  };
  $storagePre = function (string $title, string $code, string $lang = 'bash'): string {
    return '<h6 class="documentation-example-title mt-4">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h6>'
      . '<div class="terminal-mockup"><div class="terminal-header"><span class="terminal-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</span></div>'
      . '<div class="terminal-body code-block-wrapper"><button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice"><i class="far fa-copy"></i></button>'
      . '<pre class="code-block engine-code" data-lang="' . htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '</pre>'
      . '</div></div>';
  };

  // GET /storage/game
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--get">GET</span><span class="font-mono font-semibold">/storage/game</span></div>';
  ob_start();
  ?>
  <div class="api-endpoint-grid">
    <div class="api-endpoint-left">
      <p class="documentation-text"><?= __('docs_storage_get_desc') ?></p>
      <div class="api-params-title mt-4"><?= __('docs_params_query') ?></div>
      <div class="api-params-list">
        <?= $storageParamRow('game', 'int', 'required', __('docs_param_game_id')) ?>
        <?= $storageParamRow('key', 'string', 'optional', __('docs_storage_param_key')) ?>
        <?= $storageParamRow('Authorization', 'Bearer', 'optional', __('docs_storage_header_bearer')) ?>
      </div>
    </div>
    <div class="api-endpoint-right">
      <h6 class="documentation-example-title"><?= __('docs_response_example') ?></h6>
      <?= $storagePre('Response', '{
  "status": 200,
  "game_id": 123,
  "items": [
    {
      "key": "season_config",
      "value": { "enabled": true },
      "is_public": true,
      "version": 2,
      "size": 18,
      "created_at": "2026-01-01 10:00:00",
      "updated_at": "2026-01-02 10:00:00"
    }
  ],
  "count": 1
}', 'json') ?>
      <?= $storagePre('cURL', 'curl -G "' . $config['host'] . '/api/v1/storage/game" --data-urlencode "game=123" --data-urlencode "key=season_config"', 'bash') ?>
      <div data-engine-example="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
        <h6 class="documentation-example-title mt-4"><?= __('docs_example_gms') ?></h6>
        <?= $storagePre('gmi_game_storage_get', 'gmi_game_storage_get({
  key: "season_config",
  on_success: function(data) {
    show_debug_message(string(data.items));
  },
  on_error: function(err) {
    show_debug_message("Errore: " + string(err));
  }
});', 'gml') ?>
      </div>
    </div>
  </div>
  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- PUT /storage/game -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--put">PUT</span><span class="font-mono font-semibold">/storage/game</span></div>';
  ob_start();
  ?>
  <div class="api-endpoint-grid">
    <div class="api-endpoint-left">
      <p class="documentation-text"><?= __('docs_storage_put_desc') ?></p>
      <div class="api-params-title mt-4">JSON</div>
      <div class="api-params-list">
        <?= $storageParamRow('Authorization', 'Bearer', 'required', __('docs_storage_header_bearer')) ?>
        <?= $storageParamRow('game', 'int', 'required', __('docs_param_game_id')) ?>
        <?= $storageParamRow('key', 'string', 'required', __('docs_storage_param_key')) ?>
        <?= $storageParamRow('value', 'mixed', 'required', __('docs_storage_param_value')) ?>
        <?= $storageParamRow('is_public', 'bool', 'optional', __('docs_storage_param_is_public')) ?>
      </div>
    </div>
    <div class="api-endpoint-right">
      <h6 class="documentation-example-title"><?= __('docs_response_example') ?></h6>
      <?= $storagePre('Response', '{
  "status": 200,
  "game_id": 123,
  "created": true,
  "item": {
    "key": "season_config",
    "value": { "enabled": true },
    "is_public": true,
    "version": 1,
    "size": 18
  }
}', 'json') ?>
      <?= $storagePre('cURL', 'curl -X PUT "' . $config['host'] . '/api/v1/storage/game" -H "Authorization: Bearer gmi_..." -H "Content-Type: application/json" -d \'{"game":123,"key":"season_config","value":{"enabled":true},"is_public":true}\'', 'bash') ?>
      <div data-engine-example="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
        <h6 class="documentation-example-title mt-4"><?= __('docs_example_gms') ?></h6>
        <?= $storagePre('gmi_game_storage_set', 'gmi_game_storage_set({
  key: "season_config",
  value: { enabled: true },
  is_public: true,
  token: "gmi_...",
  on_success: function(data) {
    show_debug_message(string(data.item));
  },
  on_error: function(err) {
    show_debug_message("Errore: " + string(err));
  }
});', 'gml') ?>
      </div>
    </div>
  </div>
  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- DELETE /storage/game -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--delete">DELETE</span><span class="font-mono font-semibold">/storage/game</span></div>';
  ob_start();
  ?>
  <div class="api-endpoint-grid">
    <div class="api-endpoint-left">
      <p class="documentation-text"><?= __('docs_storage_delete_desc') ?></p>
      <div class="api-params-title mt-4"><?= __('docs_params_query') ?></div>
      <div class="api-params-list">
        <?= $storageParamRow('Authorization', 'Bearer', 'required', __('docs_storage_header_bearer')) ?>
        <?= $storageParamRow('game', 'int', 'required', __('docs_param_game_id')) ?>
        <?= $storageParamRow('key', 'string', 'required', __('docs_storage_param_key')) ?>
        <?= $storageParamRow('confirm', 'string', 'required', __('docs_storage_param_confirm')) ?>
      </div>
    </div>
    <div class="api-endpoint-right">
      <h6 class="documentation-example-title"><?= __('docs_response_example') ?></h6>
      <?= $storagePre('Response', '{
  "status": 200,
  "message": "Storage key deleted",
  "game_id": 123,
  "key": "season_config"
}', 'json') ?>
      <?= $storagePre('cURL', 'curl -X DELETE "' . $config['host'] . '/api/v1/storage/game?game=123&key=season_config&confirm=season_config" -H "Authorization: Bearer gmi_..."', 'bash') ?>
      <div data-engine-example="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
        <h6 class="documentation-example-title mt-4"><?= __('docs_example_gms') ?></h6>
        <?= $storagePre('gmi_game_storage_delete', 'gmi_game_storage_delete({
  key: "season_config",
  token: "gmi_...",
  on_success: function(data) {
    show_debug_message("OK");
  },
  on_error: function(err) {
    show_debug_message("Errore: " + string(err));
  }
});', 'gml') ?>
      </div>
    </div>
  </div>
  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- GET /storage/player -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--get">GET</span><span class="font-mono font-semibold">/storage/player</span></div>';
  ob_start();
  ?>
  <div class="api-endpoint-grid">
    <div class="api-endpoint-left">
      <p class="documentation-text"><?= __('docs_storage_get_desc') ?></p>
      <div class="api-params-title mt-4"><?= __('docs_params_query') ?></div>
      <div class="api-params-list">
        <?= $storageParamRow('game', 'int', 'required', __('docs_param_game_id')) ?>
        <?= $storageParamRow('token', 'string', 'optional', __('docs_storage_param_token')) ?>
        <?= $storageParamRow('Authorization', 'Bearer', 'optional', __('docs_storage_header_bearer')) ?>
        <?= $storageParamRow('player_id', 'int', 'optional', __('docs_storage_param_player_id')) ?>
        <?= $storageParamRow('key', 'string', 'optional', __('docs_storage_param_key')) ?>
      </div>
    </div>
    <div class="api-endpoint-right">
      <h6 class="documentation-example-title"><?= __('docs_response_example') ?></h6>
      <?= $storagePre('Response', '{
  "status": 200,
  "game_id": 123,
  "player_id": 42,
  "items": [
    {
      "key": "settings",
      "value": { "music": 0.5 },
      "version": 1,
      "size": 16
    }
  ],
  "count": 1
}', 'json') ?>
      <?= $storagePre('cURL', 'curl -G "' . $config['host'] . '/api/v1/storage/player" --data-urlencode "game=123" --data-urlencode "token=PLAYER_TOKEN"', 'bash') ?>
      <div data-engine-example="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
        <h6 class="documentation-example-title mt-4"><?= __('docs_example_gms') ?></h6>
        <?= $storagePre('gmi_player_storage_get', 'gmi_player_storage_get({
  key: "settings",
  on_success: function(data) {
    show_debug_message(string(data.items));
  },
  on_error: function(err) {
    show_debug_message("Errore: " + string(err));
  }
});', 'gml') ?>
      </div>
    </div>
  </div>
  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- PUT /storage/player -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--put">PUT</span><span class="font-mono font-semibold">/storage/player</span></div>';
  ob_start();
  ?>
  <div class="api-endpoint-grid">
    <div class="api-endpoint-left">
      <p class="documentation-text"><?= __('docs_storage_put_desc') ?></p>
      <div class="api-params-title mt-4">JSON</div>
      <div class="api-params-list">
        <?= $storageParamRow('game', 'int', 'required', __('docs_param_game_id')) ?>
        <?= $storageParamRow('key', 'string', 'required', __('docs_storage_param_key')) ?>
        <?= $storageParamRow('value', 'mixed', 'required', __('docs_storage_param_value')) ?>
        <?= $storageParamRow('token', 'string', 'optional', __('docs_storage_param_token')) ?>
        <?= $storageParamRow('Authorization', 'Bearer', 'optional', __('docs_storage_header_bearer')) ?>
        <?= $storageParamRow('player_id', 'int', 'optional', __('docs_storage_param_player_id')) ?>
      </div>
    </div>
    <div class="api-endpoint-right">
      <h6 class="documentation-example-title"><?= __('docs_response_example') ?></h6>
      <?= $storagePre('Response', '{
  "status": 200,
  "game_id": 123,
  "player_id": 42,
  "created": true,
  "item": {
    "key": "settings",
    "value": { "music": 0.5 },
    "version": 1,
    "size": 16
  }
}', 'json') ?>
      <?= $storagePre('cURL', 'curl -X PUT "' . $config['host'] . '/api/v1/storage/player" -H "Content-Type: application/json" -d \'{"game":123,"token":"PLAYER_TOKEN","key":"settings","value":{"music":0.5}}\'', 'bash') ?>
      <div data-engine-example="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
        <h6 class="documentation-example-title mt-4"><?= __('docs_example_gms') ?></h6>
        <?= $storagePre('gmi_player_storage_set', 'gmi_player_storage_set({
  key: "settings",
  value: { music: 0.5, lang: "it" },
  on_success: function(data) {
    show_debug_message(string(data.item));
  },
  on_error: function(err) {
    show_debug_message("Errore: " + string(err));
  }
});', 'gml') ?>
      </div>
    </div>
  </div>
  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <!-- DELETE /storage/player -->
  <?php
  $docHeader = '<div class="accordion-header-left"><span class="method-badge method-badge--delete">DELETE</span><span class="font-mono font-semibold">/storage/player</span></div>';
  ob_start();
  ?>
  <div class="api-endpoint-grid">
    <div class="api-endpoint-left">
      <p class="documentation-text"><?= __('docs_storage_delete_desc') ?></p>
      <div class="api-params-title mt-4"><?= __('docs_params_query') ?></div>
      <div class="api-params-list">
        <?= $storageParamRow('game', 'int', 'required', __('docs_param_game_id')) ?>
        <?= $storageParamRow('key', 'string', 'required', __('docs_storage_param_key')) ?>
        <?= $storageParamRow('confirm', 'string', 'required', __('docs_storage_param_confirm')) ?>
        <?= $storageParamRow('token', 'string', 'optional', __('docs_storage_param_token')) ?>
        <?= $storageParamRow('Authorization', 'Bearer', 'optional', __('docs_storage_header_bearer')) ?>
        <?= $storageParamRow('player_id', 'int', 'optional', __('docs_storage_param_player_id')) ?>
      </div>
    </div>
    <div class="api-endpoint-right">
      <h6 class="documentation-example-title"><?= __('docs_response_example') ?></h6>
      <?= $storagePre('Response', '{
  "status": 200,
  "message": "Storage key deleted",
  "game_id": 123,
  "player_id": 42,
  "key": "settings"
}', 'json') ?>
      <?= $storagePre('cURL', 'curl -X DELETE "' . $config['host'] . '/api/v1/storage/player?game=123&key=settings&confirm=settings&token=PLAYER_TOKEN"', 'bash') ?>
      <div data-engine-example="gamemaker"<?= $sdkEngine !== 'gamemaker' ? ' hidden' : '' ?>>
        <h6 class="documentation-example-title mt-4"><?= __('docs_example_gms') ?></h6>
        <?= $storagePre('gmi_player_storage_delete', 'gmi_player_storage_delete({
  key: "settings",
  on_success: function(data) {
    show_debug_message("OK");
  },
  on_error: function(err) {
    show_debug_message("Errore: " + string(err));
  }
});', 'gml') ?>
      </div>
    </div>
  </div>
  <?php
  $docContent = ob_get_clean();
  echo ui_accordion([['header' => $docHeader, 'content' => $docContent]]);
  ?>

  <div class="panel-info mt-4">
    <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_storage_note_limits') ?></p>
  </div>

  <?php
  $endpointsContent = ob_get_clean();

  // OFFLINE SYNC TAB CONTENT
  ob_start();
  ?>
  <div class="documentation-section">
    <p class="documentation-text"><?= __('docs_offline_sync_intro') ?></p>

    <h6 class="documentation-example-title mt-5"><i class="fas fa-cogs mr-2"></i><?= __('docs_offline_sync_how_title') ?></h6>
    <p class="documentation-text"><?= __('docs_offline_sync_how_text') ?></p>

    <div class="terminal-mockup mt-4 mb-6">
      <div class="terminal-header">
        <span class="terminal-title"><?= __('docs_offline_sync_example_comment') ?></span>
      </div>
      <div class="terminal-body code-block-wrapper">
        <button class="copy-code-btn" onclick="copyBlockContent(this)" data-tippy-content="Copia codice">
          <i class="far fa-copy"></i>
        </button>
        <div class="code-block jsHigh">// <?= __('docs_offline_sync_example_step1') ?><br/>gmi_scores_send({ score: 5000, leaderboard_id: 1 });</div>
      </div>
    </div>

    <h6 class="documentation-example-title mt-6"><i class="fas fa-fingerprint mr-2"></i><?= __('docs_offline_sync_idempotency_title') ?></h6>
    <p class="documentation-text"><?= __('docs_offline_sync_idempotency_text') ?></p>

    <div class="panel-info mt-4">
      <p><i class="fas fa-info-circle mr-2"></i><?= __('docs_offline_sync_note') ?></p>
    </div>
  </div>
  <?php
  $offlineSyncContent = ob_get_clean();

  // RENDER TABS
  echo ui_tabs([
    ["id" => "resources", "label" => "SDK", "icon" => "fas fa-download", "content" => '
      <div class="documentation-section">
        ' . $resourcesContent . '
      </div>
    '],
    ["id" => "security", "label" => __('docs_security_title'), "icon" => "fas fa-lock", "content" => '
      <div class="documentation-section">
        ' . $securityContent . '
      </div>
    '],
    ["id" => "endpoints", "label" => __('docs_subtitle'), "icon" => "fas fa-code", "content" => '
      <div class="documentation-section">
        ' . $endpointsContent . '
      </div>
    '],
    ["id" => "offline-sync", "label" => __('docs_offline_sync_title'), "icon" => "fas fa-sync-alt", "content" => '
      <div class="documentation-section">
        ' . $offlineSyncContent . '
      </div>
    '],
    ["id" => "errors", "label" => __('docs_errors_title'), "icon" => "fas fa-exclamation-triangle", "content" => '
      <div class="documentation-section">
        ' . $errorsContent . '
      </div>
    '],
  ]);
  ?>

  <div class="api-docs-links" id="api-docs-links" style="display:none" hidden>
    <div class="api-docs-links__head">
      <span class="api-docs-links__icon"><i class="fas fa-plug"></i></span>
      <div class="api-docs-links__text">
        <h6 class="api-docs-links__title"><?= htmlspecialchars(__('docs_api_tools_title'), ENT_QUOTES, 'UTF-8') ?></h6>
        <p class="api-docs-links__desc"><?= htmlspecialchars(__('docs_api_tools_desc'), ENT_QUOTES, 'UTF-8') ?></p>
      </div>
    </div>
    <div class="api-docs-links__grid">
      <a class="api-docs-link" href="/docs/api" target="_blank" rel="noopener noreferrer"><i class="fas fa-book"></i><span>Swagger UI</span></a>
      <a class="api-docs-link" href="/llms.txt" target="_blank" rel="noopener noreferrer"><i class="fas fa-file-alt"></i><span>llms.txt</span></a>
      <a class="api-docs-link" href="/llms-full.txt" target="_blank" rel="noopener noreferrer"><i class="fas fa-file-alt"></i><span>llms-full.txt</span></a>
      <a class="api-docs-link" href="/docs/api/agent-quickstart"><i class="fas fa-rocket"></i><span><?= htmlspecialchars(__('docs_guide_quickstart_title'), ENT_QUOTES, 'UTF-8') ?></span></a>
      <a class="api-docs-link" href="/docs/api/authentication"><i class="fas fa-lock"></i><span><?= htmlspecialchars(__('docs_guide_authentication_title'), ENT_QUOTES, 'UTF-8') ?></span></a>
      <a class="api-docs-link" href="/docs/api/tokens"><i class="fas fa-key"></i><span><?= htmlspecialchars(__('docs_guide_tokens_title'), ENT_QUOTES, 'UTF-8') ?></span></a>
      <a class="api-docs-link" href="/docs/api/storage"><i class="fas fa-database"></i><span><?= htmlspecialchars(__('docs_guide_storage_title'), ENT_QUOTES, 'UTF-8') ?></span></a>
    </div>
  </div>
</div>

<script src="https://www.w3schools.com/lib/w3codecolor.js"></script>
<script>
  w3CodeColor();

  // Engine selector: keeps ?engine= and localStorage in sync.
  (function initEngineSwitch() {
    var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-engine-btn]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-engine-panel]'));
    var examples = Array.prototype.slice.call(document.querySelectorAll('[data-engine-example]'));
    // Uncommenting a tab above automatically makes it selectable.
    var supported = buttons.map(function (btn) {
      return btn.getAttribute('data-engine-btn');
    });

    function normalize(value) {
      return supported.indexOf(value) !== -1 ? value : 'gamemaker';
    }

    function setEngine(engine) {
      engine = normalize(engine);
      buttons.forEach(function (btn) {
        var active = btn.getAttribute('data-engine-btn') === engine;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      panels.forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-engine-panel') !== engine;
      });
      examples.forEach(function (block) {
        block.hidden = block.getAttribute('data-engine-example') !== engine;
      });
      try { localStorage.setItem('gmi_docs_engine', engine); } catch (error) {}
      if (window.history && window.history.replaceState) {
        var url = new URL(window.location.href);
        url.searchParams.set('engine', engine);
        window.history.replaceState(null, '', url.toString());
      }
    }

    var initial = '';
    try { initial = new URLSearchParams(window.location.search).get('engine') || localStorage.getItem('gmi_docs_engine') || ''; } catch (error) {}
    setEngine(initial || <?= json_encode($sdkEngine) ?>);
    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        setEngine(btn.getAttribute('data-engine-btn'));
      });
    });

    // Lightweight highlighter for GDScript / GML / C# / C++ snippets.
    var KEYWORDS = {
      gdscript: 'func var const signal class extends class_name if elif else for while return await match break continue pass in is as and or not true false null self static enum preload load onready export tool super',
      gml: 'function var globalvar if else for while do repeat switch case break continue return exit with self other true false undefined noone global',
      csharp: 'using namespace class struct public private protected static void int float double bool string var new return if else for foreach while switch case break continue true false null async await override virtual',
      cpp: 'class struct public private protected virtual void int float double bool char const static return if else for while switch case break continue true false nullptr auto namespace template typename',
      python: 'from import def class return if elif else for while in is not and or pass try except with as None True False lambda yield async await print',
      javascript: 'const let var function return if else for while switch case break continue true false null undefined new class async await require module exports',
      go: 'package import func var const type struct interface return if else for range switch case break continue true false nil go defer map chan select',
      rust: 'use fn let mut pub struct enum impl trait return if else for while loop match break continue true false None Some Ok Err self Self crate mod as where',
      java: 'import package class interface extends implements public private protected static final void int long double float boolean String new return if else for while switch case break continue true false null this super try catch finally throws throw enum abstract',
    };
    var TYPES = {
      gdscript: 'int float bool String Vector2 Vector3 Dictionary Array Node Node2D Control Timer HTTPRequest FileAccess JSON OS Marshalls Crypto',
      csharp: 'UnityWebRequest ScriptableObject MonoBehaviour GameObject GmiCloudClient GmiResponse',
      cpp: 'FString TArray TMap FHttpModule UGameInstanceSubsystem Client Response ScoreOptions ListOptions',
      python: 'GmiCloud Response dict str int float bool',
      javascript: 'GmiCloud Promise Buffer',
      go: 'Client Response Config ScoreOptions ListOptions SyncOperation',
      rust: 'Client Response ScoreOptions ListOptions LoginOptions',
      java: 'GmiCloud Response ScoreOptions ListOptions Map List GmiError',
    };

    function escapeHtml(text) {
      return text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function highlight(code, lang) {
      var keywords = (KEYWORDS[lang] || '').split(' ');
      var types = (TYPES[lang] || '').split(' ');
      var out = '';
      var index = 0;
      while (index < code.length) {
        var character = code[index];
        var hashComment = lang === 'gdscript' || lang === 'python';
        if ((hashComment && character === '#') || (!hashComment && code.startsWith('//', index))) {
          var commentEnd = code.indexOf('\n', index);
          if (commentEnd === -1) commentEnd = code.length;
          out += '<span class="tok-comment">' + escapeHtml(code.slice(index, commentEnd)) + '</span>';
          index = commentEnd;
          continue;
        }
        if (character === '"' || character === "'") {
          var cursor = index + 1;
          while (cursor < code.length) {
            if (code[cursor] === '\\') { cursor += 2; continue; }
            if (code[cursor] === character) { cursor += 1; break; }
            if (code[cursor] === '\n') break;
            cursor += 1;
          }
          out += '<span class="tok-string">' + escapeHtml(code.slice(index, cursor)) + '</span>';
          index = cursor;
          continue;
        }
        if (/[0-9]/.test(character)) {
          var numberEnd = index;
          while (numberEnd < code.length && /[0-9a-fA-Fx._]/.test(code[numberEnd])) numberEnd += 1;
          out += '<span class="tok-number">' + escapeHtml(code.slice(index, numberEnd)) + '</span>';
          index = numberEnd;
          continue;
        }
        if (/[A-Za-z_]/.test(character)) {
          var wordEnd = index;
          while (wordEnd < code.length && /[A-Za-z0-9_]/.test(code[wordEnd])) wordEnd += 1;
          var word = code.slice(index, wordEnd);
          if (keywords.indexOf(word) !== -1) out += '<span class="tok-keyword">' + word + '</span>';
          else if (types.indexOf(word) !== -1) out += '<span class="tok-type">' + word + '</span>';
          else if (/^\s*\(/.test(code.slice(wordEnd))) out += '<span class="tok-function">' + word + '</span>';
          else out += escapeHtml(word);
          index = wordEnd;
          continue;
        }
        out += escapeHtml(character);
        index += 1;
      }
      return out;
    }

    document.querySelectorAll('pre.engine-code').forEach(function (block) {
      var language = block.getAttribute('data-lang') || 'gdscript';
      block.innerHTML = highlight(block.textContent, language);
    });
  })();


  // Show the API tools box only while the API List tab is open.
  (function initApiToolsVisibility() {
    var box = document.getElementById('api-docs-links');
    var page = box ? box.closest('.documentation-page') : null;
    var tabs = page ? page.querySelector('ds-tabs, .ds-tabs') : null;
    if (!box || !tabs) return;

    function activeTab() {
      var button = tabs.querySelector('.ds-tabs__btn.is-active');
      return button ? button.getAttribute('data-tab') : '';
    }

    function syncApiToolsBox() {
      var show = activeTab() === 'endpoints';
      box.hidden = !show;
      box.style.display = show ? '' : 'none';
    }

    tabs.addEventListener('click', function (event) {
      if (event.target && event.target.closest && event.target.closest('.ds-tabs__btn')) {
        setTimeout(syncApiToolsBox, 0);
      }
    });
    tabs.addEventListener('ds-tab-change', syncApiToolsBox);
    syncApiToolsBox();
  })();

  // Copy URL Helper
  function copyTextToClipboard(elementId, btn) {
    var text = document.getElementById(elementId).innerText;
    navigator.clipboard.writeText(text).then(function() {
      var icon = btn.querySelector('i');
      icon.className = 'fas fa-check';
      btn.style.color = '#4ade80';
      if (btn._tippy) {
        btn._tippy.setContent('Copiato!');
        btn._tippy.show();
      }
      setTimeout(function() {
        icon.className = 'far fa-copy';
        btn.style.color = '';
        if (btn._tippy) btn._tippy.setContent('Copia URL');
      }, 2000);
    }).catch(function(err) {
      console.error('Could not copy text: ', err);
    });
  }

  // Copy Code Block Helper
  function copyBlockContent(btn) {
    var codeBlock = btn.nextElementSibling;
    var text = codeBlock.innerText || codeBlock.textContent;
    navigator.clipboard.writeText(text).then(function() {
      btn.classList.add('copied');
      var icon = btn.querySelector('i');
      icon.className = 'fas fa-check';
      var origHTML = btn.innerHTML;
      btn.innerHTML = '<i class="fas fa-check"></i> Copiato!';
      if (btn._tippy) {
        btn._tippy.setContent('Copiato!');
        btn._tippy.show();
      }
      setTimeout(function() {
        btn.classList.remove('copied');
        icon.className = 'far fa-copy';
        btn.innerHTML = '<i class="far fa-copy"></i>';
        if (btn._tippy) btn._tippy.setContent('Copia codice');
      }, 2000);
    }).catch(function(err) {
      console.error('Could not copy code block: ', err);
    });
  }
</script>
