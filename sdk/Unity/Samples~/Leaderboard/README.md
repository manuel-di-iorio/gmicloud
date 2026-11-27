# Unity leaderboard sample

1. Import this sample from **Package Manager > GMI Cloud SDK > Samples** or copy
   the folder into `Assets/`.
2. Create a config asset: **Assets > Create > GMI Cloud > Config** and set
   `GameId`, `GameSecret` and `Environment` (`localhost` for a local server).
3. Create an empty GameObject, add `GmiCloudClient` and `LeaderboardSample`.
4. Assign the config to the client and the client to the sample in the Inspector.
5. Press Play. `LeaderboardId` defaults to 30; change it to one of your game's
   leaderboards.

The sample uses IMGUI so it works without extra UI packages.
