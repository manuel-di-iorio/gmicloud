#pragma once

#include "CoreMinimal.h"
#include "GameFramework/GameModeBase.h"
#include "GMICloudTypes.h"
#include "GMICloudExampleGameMode.generated.h"

/**
 * Minimal C++ example. Copy this header and the matching .cpp into your game's
 * Source/<YourGame>/ folder; no Blueprint setup is required.
 */
UCLASS()
class AGMICloudExampleGameMode : public AGameModeBase
{
    GENERATED_BODY()

protected:
    virtual void BeginPlay() override;

private:
    UFUNCTION()
    void HandleScoreResponse(const FGMICloudResponse& Response);

    UFUNCTION()
    void HandleLoginResponse(const FGMICloudResponse& Response);
};
