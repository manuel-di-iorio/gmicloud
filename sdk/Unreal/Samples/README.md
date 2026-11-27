# Unreal C++ example

`GMICloudExampleGameMode.h` and `GMICloudExampleGameMode.cpp` are a complete
C++-only example. No Blueprint setup is needed.

1. Copy both files into your game's `Source/<YourGame>/` folder.
2. Set `123` and `YOUR_GAME_SECRET` in the `.cpp` file.
3. Set `AGMICloudExampleGameMode` as the game mode, or move its `BeginPlay`
   code into your existing C++ game mode.

The example configures the subsystem with `ConfigureWithCredentials`, sends a
score and starts Discord login. It binds `FGMICloudResponseDelegate` through
`BindDynamic`; each callback is a `UFUNCTION` on the game mode.

The plugin must already be enabled in the project. See [`../README.md`](../README.md)
for installation and the full API.
