package com.example.BugTrackingSystem.model;

public enum UserType {
    Admin(0),Manager(1),Employee(2);

    private int type;

    UserType(int type)
    {
        this.type=type;
    }
    public int getValue()
    {
        return type;
    }

}
