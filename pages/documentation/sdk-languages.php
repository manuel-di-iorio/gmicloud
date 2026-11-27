<?php

return [
    'python' => [
        'title' => 'Python SDK',
        'desc' => __('docs_sdk_python_desc'),
        'install' => __('docs_sdk_python_install_steps'),
        'zip' => '/sdk/Python/dist/gmi-cloud-python-1.0.0.zip',
        'snippets' => [
            ['title' => 'Python', 'lang' => 'python', 'code' => <<<'CODE'
from gmi_cloud import GmiCloud

cloud = GmiCloud(123, "YOUR_GAME_SECRET")
result = cloud.send_score(5000, leaderboard_id=30, player="Harry")
if result.ok:
    print(result.data["position"])
CODE
            ],
            ['title' => 'Scores / Login / Sync', 'lang' => 'python', 'code' => <<<'CODE'
scores = cloud.get_scores(30, limit=10)
session = cloud.login()   # opens Discord in the browser
cloud.sync()              # flushes queued submissions
CODE
            ],
        ],
    ],
    'javascript' => [
        'title' => 'JavaScript SDK (browser)',
        'desc' => __('docs_sdk_javascript_desc'),
        'install' => __('docs_sdk_javascript_install_steps'),
        'token_note' => __('docs_sdk_javascript_token_note'),
        'zip' => '/sdk/JavaScript/dist/gmi-cloud-javascript-1.0.0.zip',
        'snippets' => [
            ['title' => 'Browser / JavaScript', 'lang' => 'javascript', 'code' => <<<'CODE'
<script src="gmi-cloud.js"></script>
<script>
  const cloud = new GmiCloud(123, "YOUR_GAME_SECRET");

  cloud.sendScore({ leaderboardId: 30, score: 5000, player: "Harry" })
    .then(result => {
      if (result.ok) console.log(result.data.position);
    });
</script>
CODE
            ],
            ['title' => 'Scores / Login / Sync', 'lang' => 'javascript', 'code' => <<<'CODE'
async function run() {
  const scores = await cloud.getScores({ leaderboardId: 30, limit: 10 });
  const session = await cloud.login(); // opens Discord in a new tab
  await cloud.sync();                  // flushes queued submissions
}
run();
CODE
            ],
        ],
    ],
    'node' => [
        'title' => 'Node.js SDK',
        'desc' => __('docs_sdk_node_desc'),
        'install' => __('docs_sdk_node_install_steps'),
        'zip' => '/sdk/Node/dist/gmi-cloud-node-1.0.0.zip',
        'snippets' => [
            ['title' => 'Node.js', 'lang' => 'javascript', 'code' => <<<'CODE'
const { GmiCloud } = require('./gmi-cloud-node-1.0.0');

const cloud = new GmiCloud({ gameId: 123, secret: 'YOUR_GAME_SECRET' });
const result = await cloud.sendScore({ leaderboardId: 30, score: 5000, player: 'Harry' });
if (result.ok) console.log(result.data.position);
CODE
            ],
            ['title' => 'Scores / Login / Sync', 'lang' => 'javascript', 'code' => <<<'CODE'
const scores = await cloud.getScores({ leaderboardId: 30, limit: 10 });
const session = await cloud.login(); // opens Discord
await cloud.sync();                  // flushes queued submissions
CODE
            ],
        ],
    ],
    'rust' => [
        'title' => 'Rust SDK',
        'desc' => __('docs_sdk_rust_desc'),
        'install' => __('docs_sdk_rust_install_steps'),
        'zip' => '/sdk/Rust/dist/gmi-cloud-rust-1.0.0.zip',
        'snippets' => [
            ['title' => 'Rust', 'lang' => 'rust', 'code' => <<<'CODE'
use gmi_cloud::{Client, ScoreOptions};

let mut cloud = Client::new(123, "YOUR_GAME_SECRET", "production");
let result = cloud.send_score(ScoreOptions {
    leaderboard_id: Some(30),
    score: 5000.0,
    player: "Harry".to_string(),
    ..Default::default()
});
if result.ok {
    println!("{}", result.data["position"]);
}
CODE
            ],
            ['title' => 'Scores / Login / Sync', 'lang' => 'rust', 'code' => <<<'CODE'
use gmi_cloud::{ListOptions, LoginOptions};

let scores = cloud.get_scores(ListOptions {
    leaderboard_id: 30,
    limit: Some(10),
    ..Default::default()
});
let session = cloud.login(LoginOptions::default()); // opens Discord
cloud.flush_queue();
CODE
            ],
        ],
    ],
    'go' => [
        'title' => 'Go SDK',
        'desc' => __('docs_sdk_go_desc'),
        'install' => __('docs_sdk_go_install_steps'),
        'zip' => '/sdk/Go/dist/gmi-cloud-go-1.0.0.zip',
        'snippets' => [
            ['title' => 'Go', 'lang' => 'go', 'code' => <<<'CODE'
ctx := context.Background()
cloud, err := gmicloud.New(gmicloud.Config{
    GameID: 123,
    Secret: "YOUR_GAME_SECRET",
})
if err != nil {
    panic(err)
}

leaderboard := 30
result := cloud.SendScore(ctx, gmicloud.ScoreOptions{
    LeaderboardID: &leaderboard,
    Score:         5000,
    Player:        "Harry",
})
if result.OK {
    fmt.Println(result.Data["position"])
}
CODE
            ],
            ['title' => 'Scores / Login / Sync', 'lang' => 'go', 'code' => <<<'CODE'
limit := 10
scores := cloud.GetScores(ctx, gmicloud.ListOptions{
    LeaderboardID: 30,
    Limit:         &limit,
})
session := cloud.Login(ctx, gmicloud.LoginOptions{}) // opens Discord
cloud.Sync(ctx, nil)
CODE
            ],
        ],
    ],
    'csharp' => [
        'title' => 'C# / .NET SDK',
        'desc' => __('docs_sdk_csharp_desc'),
        'install' => __('docs_sdk_csharp_install_steps'),
        'zip' => '/sdk/CSharp/dist/gmi-cloud-csharp-1.0.0.zip',
        'snippets' => [
            ['title' => 'C#', 'lang' => 'csharp', 'code' => <<<'CODE'
using GmiCloud;

var cloud = new GmiCloudClient(123, "YOUR_GAME_SECRET");
var result = await cloud.SendScoreAsync(5000, leaderboardId: 30, player: "Harry");
if (result.Ok)
{
    Console.WriteLine(result.Data["position"]);
}
CODE
            ],
            ['title' => 'Scores / Login / Sync', 'lang' => 'csharp', 'code' => <<<'CODE'
var scores = await cloud.GetScoresAsync(30, limit: 10);
var session = await cloud.LoginAsync(); // opens Discord
await cloud.SyncAsync();                // flushes queued submissions
CODE
            ],
        ],
    ],
    'cpp' => [
        'title' => 'C++ SDK',
        'desc' => __('docs_sdk_cpp_desc'),
        'install' => __('docs_sdk_cpp_install_steps'),
        'zip' => '/sdk/Cpp/dist/gmi-cloud-cpp-1.0.0.zip',
        'snippets' => [
            ['title' => 'C++', 'lang' => 'cpp', 'code' => <<<'CODE'
#include "gmi/client.hpp"
#include <iostream>

gmi::Client cloud(123, "YOUR_GAME_SECRET");

gmi::ScoreOptions options;
options.leaderboardId = 30;
options.score = 5000;
options.player = "Harry";

const gmi::Response result = cloud.sendScore(options);
if (result.ok) std::cout << result.data["position"] << "\n";
CODE
            ],
            ['title' => 'Scores / Login / Sync', 'lang' => 'cpp', 'code' => <<<'CODE'
gmi::ListOptions list;
list.leaderboardId = 30;
list.limit = 10;
const gmi::Response scores = cloud.getScores(list);

const gmi::Response session = cloud.login(); // opens Discord
cloud.flushQueue();
CODE
            ],
        ],
    ],
    'java' => [
        'title' => 'Java SDK',
        'desc' => __('docs_sdk_java_desc'),
        'install' => __('docs_sdk_java_install_steps'),
        'zip' => '/sdk/Java/dist/gmi-cloud-java-1.0.0.zip',
        'snippets' => [
            ['title' => 'Java', 'lang' => 'java', 'code' => <<<'CODE'
GmiCloud cloud = new GmiCloud(123, "YOUR_GAME_SECRET");

ScoreOptions options = new ScoreOptions();
options.leaderboardId = 30;
options.score = 5000;
options.player = "Harry";

Response result = cloud.sendScore(options);
if (result.ok) System.out.println(result.data.get("position"));
CODE
            ],
            ['title' => 'Scores / Login / Sync', 'lang' => 'java', 'code' => <<<'CODE'
ListOptions list = new ListOptions();
list.leaderboardId = 30;
list.limit = 10;
Response scores = cloud.getScores(list);

Response session = cloud.login(); // opens Discord
cloud.flushQueue();
CODE
            ],
        ],
    ],
];
