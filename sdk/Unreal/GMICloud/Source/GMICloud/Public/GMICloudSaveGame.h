#pragma once

#include "CoreMinimal.h"
#include "GameFramework/SaveGame.h"
#include "GMICloudSaveGame.generated.h"

/** Local player token storage. SaveGame files are plain, not encrypted. */
UCLASS()
class GMICLOUD_API UGMICloudSaveGame : public USaveGame
{
    GENERATED_BODY()

public:
    UPROPERTY()
    FString Token;

    UPROPERTY()
    FString Username;

    UPROPERTY()
    int64 UserId = 0;
};
