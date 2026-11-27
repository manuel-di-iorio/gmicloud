#pragma once

#include "CoreMinimal.h"
#include "Engine/DataAsset.h"
#include "GMICloudConfig.generated.h"

/** Game credentials used by UGMICloudSubsystem::Configure. */
UCLASS(BlueprintType)
class GMICLOUD_API UGMICloudConfig : public UDataAsset
{
    GENERATED_BODY()

public:
    UPROPERTY(EditAnywhere, BlueprintReadOnly, Category = "GMI Cloud")
    int32 GameId = 0;

    UPROPERTY(EditAnywhere, BlueprintReadOnly, Category = "GMI Cloud")
    FString GameSecret;

    UPROPERTY(EditAnywhere, BlueprintReadOnly, Category = "GMI Cloud")
    FString Environment = TEXT("production");
};
