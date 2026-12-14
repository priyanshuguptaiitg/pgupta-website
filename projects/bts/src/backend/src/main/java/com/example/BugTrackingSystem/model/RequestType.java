package com.example.BugTrackingSystem.model;

public enum RequestType
{
    Password(0),Project(1),Others(2);
    private int type;

    RequestType(int type)
    {
        this.type=type;
    }

    public int getValue()
    {
        return type;
    }
}
