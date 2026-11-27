package com.gmicloud;

/** Options for {@link GmiCloud#getScores(ListOptions)}. */
public final class ListOptions {
    public int leaderboardId;
    public Integer page;
    public Integer limit;
    public String order;
    public String tags;
    public String player;
    public String includePlayer;
    public String startTime;
    public String endTime;
    public String env;
    public String token;
}
