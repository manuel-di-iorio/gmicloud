#pragma once

#include "CoreMinimal.h"
#include "GMICloudTypes.generated.h"

/** Result of every asynchronous GMI Cloud call. Body is the raw JSON response. */
USTRUCT(BlueprintType)
struct FGMICloudResponse
{
    GENERATED_BODY()

    UPROPERTY(BlueprintReadOnly, Category = "GMI Cloud")
    bool bSuccess = false;

    UPROPERTY(BlueprintReadOnly, Category = "GMI Cloud")
    int32 StatusCode = 0;

    UPROPERTY(BlueprintReadOnly, Category = "GMI Cloud")
    FString Body;

    UPROPERTY(BlueprintReadOnly, Category = "GMI Cloud")
    FString ErrorCode;

    UPROPERTY(BlueprintReadOnly, Category = "GMI Cloud")
    FString ErrorMessage;

    UPROPERTY(BlueprintReadOnly, Category = "GMI Cloud")
    bool bRetryable = false;
};

DECLARE_DYNAMIC_DELEGATE_OneParam(FGMICloudResponseDelegate, const FGMICloudResponse&, Response);

/** One queued operation for SendSyncBatch. PayloadJson is the operation payload object. */
USTRUCT(BlueprintType)
struct FGMICloudSyncOperation
{
    GENERATED_BODY()

    UPROPERTY(BlueprintReadWrite, Category = "GMI Cloud")
    FString OpId;

    UPROPERTY(BlueprintReadWrite, Category = "GMI Cloud")
    FString Type = TEXT("score.submit");

    UPROPERTY(BlueprintReadWrite, Category = "GMI Cloud")
    FString PayloadJson;
};
