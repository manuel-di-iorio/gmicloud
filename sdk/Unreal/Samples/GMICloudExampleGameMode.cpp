#include "GMICloudExampleGameMode.h"

#include "Engine/GameInstance.h"
#include "GMICloudSubsystem.h"

void AGMICloudExampleGameMode::BeginPlay()
{
    Super::BeginPlay();

    UGameInstance* GameInstance = GetGameInstance();
    UGMICloudSubsystem* Cloud = GameInstance
        ? GameInstance->GetSubsystem<UGMICloudSubsystem>()
        : nullptr;
    if (Cloud == nullptr)
    {
        UE_LOG(LogTemp, Error, TEXT("GMI Cloud subsystem is unavailable."));
        return;
    }

    // Use "localhost" while developing and "production" in a shipped build.
    Cloud->ConfigureWithCredentials(123, TEXT("YOUR_GAME_SECRET"), TEXT("localhost"));

    FGMICloudResponseDelegate ScoreDelegate;
    ScoreDelegate.BindDynamic(this, &AGMICloudExampleGameMode::HandleScoreResponse);
    Cloud->SendScore(30, 5000.0f, TEXT("Harry"), TEXT(""), TEXT("higher"), ScoreDelegate);

    FGMICloudResponseDelegate LoginDelegate;
    LoginDelegate.BindDynamic(this, &AGMICloudExampleGameMode::HandleLoginResponse);
    Cloud->Login(LoginDelegate);
}

void AGMICloudExampleGameMode::HandleScoreResponse(const FGMICloudResponse& Response)
{
    if (Response.bSuccess)
    {
        UE_LOG(LogTemp, Log, TEXT("GMI Cloud score response: %s"), *Response.Body);
    }
    else
    {
        UE_LOG(LogTemp, Error, TEXT("GMI Cloud score failed: %s - %s"),
            *Response.ErrorCode, *Response.ErrorMessage);
    }
}

void AGMICloudExampleGameMode::HandleLoginResponse(const FGMICloudResponse& Response)
{
    if (Response.bSuccess)
    {
        UE_LOG(LogTemp, Log, TEXT("GMI Cloud login completed."));
    }
    else
    {
        UE_LOG(LogTemp, Error, TEXT("GMI Cloud login failed: %s - %s"),
            *Response.ErrorCode, *Response.ErrorMessage);
    }
}
